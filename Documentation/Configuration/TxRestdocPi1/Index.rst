.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*- with BOM.

.. include:: ../../Includes.txt


.. _ts-plugin-tx-restdoc-pi1:

plugin.tx_restdoc_pi1
---------------------

.. only:: html

   .. contents::
      :local:
      :depth: 1


Properties
^^^^^^^^^^

.. container:: ts-properties

   ===================================================== ===================================================================== ======================= ==================
   Property                                              Data type                                                             :ref:`t3tsref:stdwrap`  Default
   ===================================================== ===================================================================== ======================= ==================
   path_                                                 :ref:`t3tsref:data-type-string`                                       yes                     *empty*
   defaultFile_                                          :ref:`t3tsref:data-type-string`                                       yes                     "index"
   mode_                                                 :ref:`t3tsref:data-type-string`                                       yes                     *empty*
   rootPage_                                             :ref:`t3tsref:data-type-integer`                                      yes                     *empty*
   showPermanentLink_                                    :ref:`t3tsref:data-type-boolean`                                      yes                     0
   documentStructureMaxDocuments_                        :ref:`t3tsref:data-type-integer`                                      yes                     50
   advertiseSphinx_                                      :ref:`t3tsref:data-type-boolean`                                      yes                     1
   addHeadPagination_                                    :ref:`t3tsref:data-type-boolean`                                      yes                     1
   publishSources_                                       :ref:`t3tsref:data-type-boolean`                                      yes                     1
   highlightSearchTerms_                                 :ref:`t3tsref:data-type-boolean`                                      yes                     1
   baseWrap_                                             :ref:`t3tsref:stdwrap`                                                yes                     *empty*
   ===================================================== ===================================================================== ======================= ==================


Property details
^^^^^^^^^^^^^^^^

.. only:: html

   .. contents::
      :local:
      :depth: 1


Constants
^^^^^^^^^

The static template "Sphinx Documentation Viewer: Base" reads its settings from the constants
``plugin.tx_restdoc.<property>`` (``path``, ``defaultFile``, ``showPermanentLink``,
``documentStructureMaxDocuments``, ``advertiseSphinx``, ``addHeadPagination``, ``publishSources``,
``highlightSearchTerms``). Overriding the constant ``path`` in an extension template of a page is the
easiest way to show another documentation.


.. _ts-plugin-tx-restdoc-pi1-path:

path
""""

:typoscript:`plugin.tx_restdoc_pi1.path =` :ref:`t3tsref:data-type-string`

Path to the root directory of the documentation, i.e. the directory containing the
:file:`index.fjson` built by Sphinx (``sphinx-build -b json``). The directory must be within the
public path. Supported notations:

- ``fileadmin/path/to/documentation/`` (relative to the public path, recommended)
- ``t3://folder?storage=1&identifier=%2Fpath%2Fto%2Fdocumentation%2F``
- ``file:1:/path/to/documentation/`` (legacy), for storages using the local driver only

The content element offers the same setting as a FlexForm field, which has priority over TypoScript.


.. _ts-plugin-tx-restdoc-pi1-defaultFile:

defaultFile
"""""""""""

:typoscript:`plugin.tx_restdoc_pi1.defaultFile =` :ref:`t3tsref:data-type-string`

Default file (main file), without extension. Sphinx names the root document ``index`` (lowercase)
but the index of a directory ``Index`` (the case matters).


.. _ts-plugin-tx-restdoc-pi1-mode:

mode
""""

:typoscript:`plugin.tx_restdoc_pi1.mode =` :ref:`t3tsref:data-type-string`

Either ``BODY``, ``TOC``, ``MASTER_TOC``, ``RECENT``, ``TITLE``, ``QUICK_NAVIGATION``,
``BREADCRUMB``, ``REFERENCES``, ``FILENAME`` or ``SEARCH`` to setup the plugin
from TypoScript (see :ref:`admin-manual-typoscript`).


.. _ts-plugin-tx-restdoc-pi1-rootPage:

rootPage
""""""""

:typoscript:`plugin.tx_restdoc_pi1.rootPage =` :ref:`t3tsref:data-type-integer`

UID of the page showing the documentation. This setting is used when mode_ is
``SEARCH`` or ``REFERENCES`` to link back to the documentation from the search results or references,
typically when the search form is on a dedicated page.


.. _ts-plugin-tx-restdoc-pi1-showPermanentLink:

showPermanentLink
"""""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.showPermanentLink =` :ref:`t3tsref:data-type-boolean`

Whether permanent links should be added to each section.


.. _ts-plugin-tx-restdoc-pi1-documentStructureMaxDocuments:

documentStructureMaxDocuments
"""""""""""""""""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.documentStructureMaxDocuments =` :ref:`t3tsref:data-type-integer`

Maximal number of documents to be processed at once when generating the
documentation's structure.


.. _ts-plugin-tx-restdoc-pi1-advertiseSphinx:

advertiseSphinx
"""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.advertiseSphinx =` :ref:`t3tsref:data-type-boolean`

Whether header JS block should be generated to advertise Sphinx to plugins such
as Wappalizer_.


.. _ts-plugin-tx-restdoc-pi1-addHeadPagination:

addHeadPagination
"""""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.addHeadPagination =` :ref:`t3tsref:data-type-boolean`

Whether pagination links should be added to the HEAD part. See Google's
`Webmaster Central Blog`_ for additional information.


.. _ts-plugin-tx-restdoc-pi1-publishSources:

publishSources
""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.publishSources =` :ref:`t3tsref:data-type-boolean`

If active, the sources of your documentation (content of directory ``_sources/``)
will be published as plain text and a link to the source of the current chapter is available in
the quick navigation (field ``source_uri``).


.. _ts-plugin-tx-restdoc-pi1-highlightSearchTerms:

highlightSearchTerms
""""""""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.highlightSearchTerms =` :ref:`t3tsref:data-type-boolean`

Whether the terms searched for are highlighted when a chapter is opened from the search results
(loads a small deferred script, see :ref:`development-architecture`).


.. _ts-plugin-tx-restdoc-pi1-baseWrap:

baseWrap
""""""""

:typoscript:`plugin.tx_restdoc_pi1.baseWrap =` :ref:`t3tsref:stdwrap`

Override the default wrap for the plugin:

.. code-block:: html

   <div class="tx-restdoc-pi1">
       ...
   </div>

.. warning::

   Default wrap is **not** applied when mode_ is either ``TITLE`` or
   ``FILENAME`` but baseWrap will be applied if defined.
