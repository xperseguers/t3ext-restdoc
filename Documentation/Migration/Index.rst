.. include:: ../Includes.txt


.. _migration:

Migrating from version 2.x
==========================

Version 3.0 is a nearly complete rewrite for TYPO3 v13 and v14. This chapter
lists what changed and what you need to do when upgrading a website running
TYPO3 v11 or earlier (version 2.x of this extension). Update TYPO3 first, then
the extension.

.. rst-class:: bignums

1. Run the upgrade wizard

   The plugin is not a "General Plugin" (``list_type``) anymore but has its own
   content type ``restdoc_pi1``. Run the wizard "[EXT:restdoc] Migrate plugin to
   dedicated CType" (Admin Tools > Upgrade > Upgrade Wizard or
   ``vendor/bin/typo3 upgrade:run restdocPluginCType``). It converts the content
   elements and the permissions of the backend groups. The FlexForm settings
   are unchanged.

2. Configure the routing

   Pretty URLs do not need RealURL nor the former ``RestdocPlugin`` enhancer
   anymore: add the core ``PageType`` and ``Plugin`` enhancers to the site
   configuration, see :ref:`configuration-routing`. The chapter path is a
   transparent part of the URL.

   Former URLs using ``|`` or ``\`` as separator or ending with ``index`` are
   redirected (HTTP 301) to the canonical URL.

3. Replace the hooks

   The hooks are PSR-14 events, see :ref:`development-events`.

4. Replace the sitemap table

   The table ``tx_restdoc_toc`` is gone, chapters are provided to EXT:seo
   instead, see :ref:`configuration-sitemap`.

5. Review your TypoScript

   - The default document is the lowercase ``index`` (was ``Index``)
   - The static template for Bootstrap 4 is replaced by one for Bootstrap 5:
     select "Sphinx Documentation Viewer: Bootstrap 5.x" instead
   - Site sets (``causal/restdoc``, ``causal/restdoc-bootstrap5``) are available as an alternative to the static templates
   - jQuery is not needed anymore, the search runs in the browser without it
   - Language labels come from XLIFF files only (no ``_LOCAL_LANG`` override)

6. Check the result

   Browse a few chapters, the index, the search and the sitemap, and have a
   look at the log of your web server for 404 errors: chapters that were
   removed from the documentation are not redirected.
