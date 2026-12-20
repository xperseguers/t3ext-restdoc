.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*-

.. include:: ../Includes.txt


.. _development-architecture:

Architecture
============

.. only:: html

   .. contents::
      :local:
      :depth: 2


Request flow
------------

The chapters of a documentation are **not** TYPO3 pages. A TYPO3 page carries the
plugin and the chapter is a (static) argument of the route enhancer, see
:ref:`configuration-routing`. The plugin entry point is
:php:`\Causal\Restdoc\Plugin\Pi1::main()`, called by TypoScript
(``plugin.tx_restdoc_pi1 = USER``), either through the content element or from any
TypoScript object:

#. The settings (:php:`Configuration\PluginSettings`) are built from TypoScript and
   overlaid with the FlexForm of the content element.
#. The document root is resolved and jailed within the public path
   (:php:`Resource\DocumentRootResolver`): plain relative paths,
   ``t3://folder?...`` and legacy ``file:UID:/...`` are supported.
#. The requested chapter (argument ``tx_restdoc_pi1[doc]``) is normalized
   (:php:`Routing\ChapterNormalizer`). Invalid or unknown chapters answer **404**,
   legacy forms (``|`` or ``\`` separators, explicit ``index``, ...) answer
   **301** to the canonical URL.
#. The JSON file is loaded by :php:`Reader\SphinxJson` and the mode is rendered.
#. The output may be modified by an event (see :ref:`development-events`).


Services
--------

======================================================= =================================================================
Class                                                   Responsibility
======================================================= =================================================================
:php:`Plugin\Pi1`                                       Entry point (``USER``), dispatches the modes
:php:`Reader\SphinxJson`                                Reads ``*.fjson``, ``globalcontext.json``, ``objects.inv``
:php:`Reader\ChapterLister`                             Lists chapters and their modification time (``RECENT``, sitemap)
:php:`Routing\DocumentUrlBuilder`                       Generates (transparent) URLs through the TYPO3 router
:php:`Rendering\BodyRenderer`                           Body of a chapter, images and tags through TypoScript
:php:`Rendering\GenindexRenderer`                       General index
:php:`Rendering\ReferencesRenderer`                     Table of ``:ref:`` labels
:php:`Search\SearchFormRenderer`                        Search form, search runs in the browser
:php:`Source\SourceResponseFactory`                     Publishes ``_sources/*.txt`` as plain text
:php:`Menu\MenuBuilder`                                 Entries of TOC, breadcrumb, previous/next, ...
:php:`Menu\MenuProvider`                                HMENU (``special = userfunction``) adapter
:php:`ContentObject\RestMetadataContentObject`          Content object ``REST_METADATA``
:php:`Sitemap\RestdocXmlSitemapDataProvider`            Provider for the XML sitemap of EXT:seo (optional)
======================================================= =================================================================


Using the menus from your own TypoScript
----------------------------------------

The menus are plain HMENU objects fed by a user function (the plugin must have been
rendered before on the same page, e.g. with the ``baseWrap`` emptied):

.. code-block:: typoscript

   lib.docMenu = HMENU
   lib.docMenu {
       special = userfunction
       special.userFunc = Causal\Restdoc\Menu\MenuProvider->makeMenuArray
       # menu, master_menu, previous, next, breadcrumb, rootline_breadcrumb or updated
       special.userFunc.type = menu
       1 = TMENU
       1.NO.wrapItemAndSub = <li> | </li>
   }

.. note::

   Entries are completed with the fields TYPO3 requires from a page record, so
   your own ``HMENU`` configuration may use them as usual (``title``,
   ``_OVERRIDE_HREF``, ``ITEM_STATE``, ``SYS_LASTCHANGED``, ``_SUB_MENU``).


Client-side JavaScript
----------------------

:file:`Resources/Public/JavaScript/restdoc.js` has no dependency. It searches the
``searchindex.json`` built by Sphinx and highlights the terms searched for. Index
terms are stemmed by Sphinx in a language-dependent way, the script therefore
matches by prefix. The query is kept in the URL fragment (``#q=...``) on purpose:
a query string would require a ``cHash``.
