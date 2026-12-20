.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*-

.. include:: ../../Includes.txt


.. _configuration-routing:

Routing
-------

.. only:: html

   .. contents::
      :local:
      :depth: 2


The chapters of a documentation are not TYPO3 pages, yet their URLs should look like
genuine subpages, e.g.:

.. code-block:: text

   /resources/documentation/english/General/Introduction/Architecture.html

where ``/resources/documentation/english`` is the slug of the TYPO3 page carrying the plugin
and ``General/Introduction/Architecture`` is the chapter (:file:`Architecture.fjson`).
The extension needs **no custom enhancer**: the Plugin enhancer and the PageType decorator of
TYPO3 are all you need. Edit :file:`config/sites/<identifier>/config.yaml`:

.. code-block:: yaml

   routeEnhancers:
     PageTypeSuffix:
       type: PageType
       default: .html
       index: ''
       map:
         .html: 0
     Restdoc:
       type: Plugin
       namespace: tx_restdoc_pi1
       # UIDs of the pages carrying the plugin
       limitToPages: [906, 907]
       routePath: '/{doc}'
       requirements:
         doc: '.+'
       static:
         doc: true

``limitToPages``
   List the pages carrying the plugin. You may find them with:

   .. code-block:: sql

      SELECT DISTINCT pid FROM tt_content
      WHERE CType = 'restdoc_pi1' AND deleted = 0 AND sys_language_uid = 0;

``requirements``
   ``.+`` lets the chapter contain slashes.

``static``
   Makes ``doc`` a static argument: no ``cHash`` is needed or generated and every chapter gets
   its own page cache entry.

.. tip::

   Omit the ``PageType`` decorator if you want URLs without suffix.


Behaviour
^^^^^^^^^

- The URL of the documentation's root document is the one of the page itself
  (``/resources/documentation/english.html``).
- Unknown chapters and attempts to leave the documentation (``..``) answer **404**.
- Legacy URLs answer **301** to the canonical URL: ``|`` and ``\`` as separators (RealURL used
  to encode them as ``%7C``), explicit ``index.html``, doubled ``.html`` or duplicate slashes.
- Links within the documentation, images and downloads are rewritten to match this scheme.
- The language of the website is the one of the page: translated documentations are typically
  emulated with sibling pages carrying their own ``path`` (see :ref:`ts-plugin-tx-restdoc-pi1-path`),
  thus without any language prefix in the URL.
- The ``_sources`` of the documentation are published as plain text (see
  :ref:`ts-plugin-tx-restdoc-pi1-publishSources`), e.g.
  ``/resources/documentation/english/_sources/General/Index.rst.txt.html``.
