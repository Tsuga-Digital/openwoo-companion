.PHONY: plugin-test plugin-i18n-test plugin-pairing-test

plugin-test:
	php tests/run-tests.php

plugin-pairing-test:
	node --test tests/pairing.test.cjs

plugin-i18n-test:
	@set -e; for catalog in languages/*.po; do \
		msgcmp "$$catalog" languages/openwoo-companion.pot; \
		msgfmt --check --check-format -o /dev/null "$$catalog"; \
		msgunfmt "$${catalog%.po}.mo" | msgcmp - languages/openwoo-companion.pot; \
	done

.PHONY: plugin-package
plugin-package:
	@set -eu; \
	staging=$$(mktemp -d); \
	trap 'rm -rf "$$staging"' EXIT; \
	mkdir -p dist "$$staging/openwoo-companion"; \
	cp -R openwoo-companion.php uninstall.php readme.txt LICENSE includes assets languages "$$staging/openwoo-companion/"; \
	(cd "$$staging" && zip -q -r -X openwoo-companion.zip openwoo-companion -x '*/.DS_Store'); \
	mv "$$staging/openwoo-companion.zip" dist/openwoo-companion.zip
