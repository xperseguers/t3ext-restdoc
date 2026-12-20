.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*- with BOM.

.. include:: ../../Includes.txt
.. include:: Images.txt


Plugin options
--------------

The plugin options let you choose whether the content of the file (BODY), the
table of contents (TOC), the master table of contents (MASTER_TOC), the quick
navigation (QUICK_NAVIGATION) or a list of references (REFERENCES) should be
generated. The table of contents is in fact a contextual menu for the current
chapter, aka a "mini-toc" whereas the quick navigation shows previous/next
links, typically after the content of the file, in a footer.

|plugin_options|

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
   is needed. Search results link to the chapters (on the page given by ``rootPage``, if the
   search form is on another page) and the terms are highlighted in the chapter.
