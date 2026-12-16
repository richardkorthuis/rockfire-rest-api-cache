#!/usr/bin/env bash

if [ $# -lt 3 ]; then
	echo "usage: $0 <db-name> <db-user> <db-pass> [db-host] [wp-version] [skip-database-creation] [wc-version]"
	exit 1
fi

DB_NAME=$1
DB_USER=$2
DB_PASS=$3
DB_HOST=${4-localhost}
WP_VERSION=${5-latest}
SKIP_DB_CREATE=${6-false}
WC_VERSION=${7-}

TMPDIR=${TMPDIR-/tmp}
TMPDIR=$(echo "$TMPDIR" | sed -e "s/\/$//")
WP_TESTS_DIR=${WP_TESTS_DIR-$TMPDIR/wordpress-tests-lib}
WP_CORE_DIR=${WP_CORE_DIR-$TMPDIR/wordpress/}

# GitHub and wordpress.org downloads sometimes answer 504 for a while: retry before failing the job.
download() {
	if [ "$(which curl)" ]; then
		curl --fail --retry 5 --retry-delay 10 --retry-all-errors --location --silent --show-error --output "$2" "$1"
	elif [ "$(which wget)" ]; then
		wget -nv --tries=6 --waitretry=10 --retry-on-http-error=429,500,502,503,504 -O "$2" "$1"
	else
		echo "Error: curl or wget not found."
		exit 1
	fi
}

if [[ $WP_VERSION =~ ^[0-9]+\.[0-9]+\-(beta|RC)[0-9]+$ ]]; then
	WP_BRANCH=${WP_VERSION%\-*}
	WP_TESTS_TAG="branches/$WP_BRANCH"
elif [[ $WP_VERSION =~ ^[0-9]+\.[0-9]+$ ]]; then
	WP_TESTS_TAG="branches/$WP_VERSION"
elif [[ $WP_VERSION =~ [0-9]+\.[0-9]+\.[0-9]+ ]]; then
	# wordpress-develop tags a major release as x.y.0 (e.g. 7.2.0), not x.y.
	WP_TESTS_TAG="tags/$WP_VERSION"
elif [[ $WP_VERSION == 'nightly' || $WP_VERSION == 'trunk' ]]; then
	WP_TESTS_TAG="trunk"
else
	# http serves a single offer, whereas https serves multiple. we only want one
	download http://api.wordpress.org/core/version-check/1.7/ /tmp/wp-latest.json
	grep '[0-9]+\.[0-9]+(\.[0-9]+)?' /tmp/wp-latest.json
	LATEST_VERSION=$(grep -o '"version":"[^"]*' /tmp/wp-latest.json | sed 's/"version":"//')
	if [[ -z "$LATEST_VERSION" ]]; then
		echo "Latest WordPress version could not be found"
		exit 1
	fi
	# The API names a major release x.y; wordpress-develop tags it x.y.0.
	if [[ $LATEST_VERSION =~ ^[0-9]+\.[0-9]+$ ]]; then
		LATEST_VERSION="$LATEST_VERSION.0"
	fi
	WP_TESTS_TAG="tags/$LATEST_VERSION"
fi

set -ex

install_wp() {
	if [ -d "$WP_CORE_DIR" ]; then
		return
	fi

	mkdir -p "$WP_CORE_DIR"

	if [[ $WP_VERSION == 'nightly' || $WP_VERSION == 'trunk' ]]; then
		mkdir -p "$TMPDIR/wordpress-nightly"
		download https://wordpress.org/nightly-builds/wordpress-latest.zip "$TMPDIR/wordpress-nightly/wordpress-nightly.zip"
		unzip -q "$TMPDIR/wordpress-nightly/wordpress-nightly.zip" -d "$TMPDIR/wordpress-nightly/"
		mv "$TMPDIR/wordpress-nightly/wordpress/"* "$WP_CORE_DIR"
	else
		if [ "$WP_VERSION" == 'latest' ]; then
			local ARCHIVE_NAME='latest'
		elif [[ $WP_VERSION =~ [0-9]+\.[0-9]+ ]]; then
			# https serves multiple offers, whereas http serves single.
			download https://api.wordpress.org/core/version-check/1.7/ "$TMPDIR/wp-latest.json"
			if [[ $WP_VERSION =~ [0-9]+\.[0-9]+\.[0] ]]; then
				LATEST_VERSION=${WP_VERSION%??}
			else
				LATEST_VERSION=$WP_VERSION
			fi
			local ARCHIVE_NAME="wordpress-$LATEST_VERSION"
		else
			local ARCHIVE_NAME="wordpress-$WP_VERSION"
		fi
		download https://wordpress.org/${ARCHIVE_NAME}.tar.gz "$TMPDIR/wordpress.tar.gz"
		tar --strip-components=1 -zxmf "$TMPDIR/wordpress.tar.gz" -C "$WP_CORE_DIR"
	fi

	download https://raw.githubusercontent.com/markoheijnen/wp-mysqli/master/db.php "$WP_CORE_DIR/wp-content/db.php"
}

install_wc() {
	# WooCommerce is opt-in: the main and multisite suites never pass a version.
	if [ -z "$WC_VERSION" ]; then
		return
	fi

	if ! [[ $WC_VERSION =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
		echo "Error: the WooCommerce version must have the x.y.z format (for example 11.1.2), got '$WC_VERSION'." >&2
		exit 1
	fi

	local WC_DIR="$WP_CORE_DIR/wp-content/plugins/woocommerce"
	local WC_VERSION_PATTERN="^ \* Version: ${WC_VERSION//./\\.}[[:space:]]*\$"

	# Already installed at the requested version: nothing to download.
	if [ -f "$WC_DIR/woocommerce.php" ] && grep -Eq "$WC_VERSION_PATTERN" "$WC_DIR/woocommerce.php"; then
		return
	fi

	local WC_WORK_DIR
	WC_WORK_DIR=$(mktemp -d "$TMPDIR/wc-install.XXXXXX")

	download "https://downloads.wordpress.org/plugin/woocommerce.${WC_VERSION}.zip" "$WC_WORK_DIR/woocommerce.zip"
	unzip -q "$WC_WORK_DIR/woocommerce.zip" -d "$WC_WORK_DIR/extract"

	if [ ! -f "$WC_WORK_DIR/extract/woocommerce/woocommerce.php" ]; then
		echo "Error: the WooCommerce $WC_VERSION archive does not contain woocommerce/woocommerce.php." >&2
		rm -rf "$WC_WORK_DIR"
		exit 1
	fi

	mkdir -p "$WP_CORE_DIR/wp-content/plugins"
	rm -rf "$WC_DIR"
	mv "$WC_WORK_DIR/extract/woocommerce" "$WC_DIR"

	rm -rf "$WC_WORK_DIR"
}

install_test_suite() {
	# portable in-place argument for both GNU sed and Mac OSX sed
	if [[ $(uname -s) == 'Darwin' ]]; then
		local ioption='-i.bak'
	else
		local ioption='-i'
	fi

	# set up testing suite if the library hasn't been fully downloaded yet
	# (a previous partial run can leave the dir present without `includes/`).
	if [ ! -d "$WP_TESTS_DIR/includes" ]; then
		mkdir -p "$WP_TESTS_DIR"
		rm -rf "$WP_TESTS_DIR/includes" "$WP_TESTS_DIR/data"

		# Translate the svn-style $WP_TESTS_TAG into a GitHub archive ref for wordpress-develop.
		case "$WP_TESTS_TAG" in
			tags/*)
				local GH_REF="refs/tags/${WP_TESTS_TAG#tags/}"
				;;
			branches/*)
				local GH_REF="refs/heads/${WP_TESTS_TAG#branches/}"
				;;
			trunk)
				local GH_REF="refs/heads/trunk"
				;;
			*)
				echo "Unrecognized WP_TESTS_TAG: $WP_TESTS_TAG"
				exit 1
				;;
		esac

		download "https://github.com/WordPress/wordpress-develop/archive/${GH_REF}.tar.gz" "$TMPDIR/wp-develop.tar.gz"

		rm -rf "$TMPDIR/wp-develop-extract"
		mkdir -p "$TMPDIR/wp-develop-extract"
		tar -xzf "$TMPDIR/wp-develop.tar.gz" -C "$TMPDIR/wp-develop-extract"

		local EXTRACTED_DIR
		EXTRACTED_DIR=$(find "$TMPDIR/wp-develop-extract" -maxdepth 1 -type d -name "wordpress-develop-*" | head -1)
		if [ -z "$EXTRACTED_DIR" ] || [ ! -d "$EXTRACTED_DIR/tests/phpunit/includes" ]; then
			echo "Failed to extract wordpress-develop archive."
			exit 1
		fi

		cp -R "$EXTRACTED_DIR/tests/phpunit/includes" "$WP_TESTS_DIR/includes"
		cp -R "$EXTRACTED_DIR/tests/phpunit/data" "$WP_TESTS_DIR/data"

		rm -rf "$TMPDIR/wp-develop.tar.gz" "$TMPDIR/wp-develop-extract"
	fi

	if [ ! -f "$WP_TESTS_DIR/wp-tests-config.php" ]; then
		# From GitHub like the suite itself: SVN names a major release x.y, while $WP_TESTS_TAG uses the x.y.0 tag of
		# wordpress-develop. tags/<v>, branches/<v> and trunk all map to the ref <v> (or trunk) on GitHub.
		download "https://raw.githubusercontent.com/WordPress/wordpress-develop/${WP_TESTS_TAG#*/}/wp-tests-config-sample.php" "$WP_TESTS_DIR/wp-tests-config.php"
		# remove all forward slashes in the end
		WP_CORE_DIR=$(echo "$WP_CORE_DIR" | sed "s:/\+$::")

		# When running under MSYS/Cygwin (Git Bash on Windows), translate bash paths to a
		# Windows-style path PHP can resolve.
		if command -v cygpath > /dev/null 2>&1; then
			WP_CORE_DIR_PHP=$(cygpath -m "$WP_CORE_DIR")
		else
			WP_CORE_DIR_PHP="$WP_CORE_DIR"
		fi

		sed $ioption "s|dirname( __FILE__ ) . '/src/'|'$WP_CORE_DIR_PHP/'|" "$WP_TESTS_DIR"/wp-tests-config.php
		sed $ioption "s/youremptytestdbnamehere/$DB_NAME/" "$WP_TESTS_DIR"/wp-tests-config.php
		sed $ioption "s/yourusernamehere/$DB_USER/" "$WP_TESTS_DIR"/wp-tests-config.php
		sed $ioption "s/yourpasswordhere/$DB_PASS/" "$WP_TESTS_DIR"/wp-tests-config.php
		sed $ioption "s|localhost|${DB_HOST}|" "$WP_TESTS_DIR"/wp-tests-config.php
	fi
}

install_db() {
	if [ "${SKIP_DB_CREATE}" = "true" ]; then
		return 0
	fi

	# parse DB_HOST for port or socket references
	local PARTS=(${DB_HOST//\:/ })
	local DB_HOSTNAME=${PARTS[0]};
	local DB_SOCK_OR_PORT=${PARTS[1]};
	local EXTRA=""

	if ! [ -z "$DB_HOSTNAME" ] ; then
		if [ "$(echo "$DB_SOCK_OR_PORT" | grep -e '^[0-9]\{1,\}$')" ]; then
			EXTRA=" --host=$DB_HOSTNAME --port=$DB_SOCK_OR_PORT --protocol=tcp"
		elif ! [ -z "$DB_SOCK_OR_PORT" ] ; then
			EXTRA=" --socket=$DB_SOCK_OR_PORT"
		elif ! [ -z "$DB_HOSTNAME" ] ; then
			EXTRA=" --host=$DB_HOSTNAME --protocol=tcp"
		fi
	fi

	# create database (idempotent: skips if it already exists)
	mysql --user="$DB_USER" --password="$DB_PASS"$EXTRA -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\`;"
}

install_wp
install_wc
install_test_suite
install_db
