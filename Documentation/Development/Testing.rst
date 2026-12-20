.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*-

.. include:: ../Includes.txt


.. _development-testing:

Testing
=======

The extension is tested with PHPUnit (unit and functional tests), PHPStan and
PHP-CS-Fixer, the same way as the other ``causal/*`` extensions. The matrix of the
continuous integration covers PHP 8.2 to 8.6 and TYPO3 v13 and v14.

.. code-block:: bash

   composer install
   composer cs               # PHP-CS-Fixer (dry-run), "csfix" to fix
   composer stan             # PHPStan
   composer test             # unit tests
   composer test-functional  # functional tests (SQLite)

Fixtures are real excerpts of the documentation of lionsbase.org
(:file:`Tests/Fixtures/lionsbase/{en,fr}`).


Demo website
------------

:file:`Build/dev-site/` contains the seed of a demo website (English and French
documentation, menus, search, language switcher), built from the actual
configuration of a production website. Install it in a DDEV project hosting the
extension, then check the main URLs:

.. code-block:: bash

   Build/dev-site/install.sh
   Build/dev-site/acceptance.sh
