.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*- with BOM.

.. include:: ../../Includes.txt


Plugin options
--------------

The plugin options let you choose what should be generated:

BODY
   The content of the chapter.

TOC
   The table of contents, in fact a contextual menu for the current chapter,
   aka a "mini-toc", with the previous and next topics.

MASTER_TOC
   The master table of contents, i.e. the whole documentation.

BREADCRUMB
   The path from the documentation's root to the current chapter, to be merged
   with the breadcrumb menu of your website.

RECENT
   The most recently modified chapters.

QUICK_NAVIGATION
   Previous/next links, typically after the content of the file, in a footer.

REFERENCES
   The index of the documentation (page ``genindex``), i.e. the list of
   references.

SEARCH
   A search form.

The plugin is a dedicated content type ("Sphinx Documentation Viewer") of the
"Plugins" tab of the new content element wizard. All modes of a page normally
share the very same documentation root (``path``).

.. tip::

   Screenshot above shows a non-FAL documentation root. The following syntaxes
   are supported:

   - ``fileadmin/path/to/documentation/``
   - ``t3://folder?storage=1&identifier=...``
   - ``file:1:/path/to/documentation/``


Search Form
^^^^^^^^^^^

A search form may be generated with option (SEARCH).

.. note::

   The search runs in the browser, on the file ``searchindex.json`` built by Sphinx. No jQuery
   is needed. Search results show an excerpt of the chapters (read from the ``.fjson`` files next to the search index) and link to the chapters (on the page given by ``rootPage``, if the
   search form is on another page) and the terms are highlighted in the chapter.
