.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*- with BOM.

.. include:: ../../Includes.txt


.. _ts-plugin-tx-restdoc-pi1-setup:

plugin.tx_restdoc_pi1.setup
---------------------------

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
   `BODY.image.renderObj`_                               :ref:`cObject <t3tsref:cobjects>`                                     no                      *see* `setup.txt`_
   `TOC.renderObj`_                                      :ref:`cObject <t3tsref:cobjects>`                                     no                      *see* `setup.txt`_
   `MASTER_TOC.renderObj`_                               :ref:`cObject <t3tsref:cobjects>`                                     no                      *see* `setup.txt`_
   `RECENT.renderObj`_                                   :ref:`cObject <t3tsref:cobjects>`                                     no                      *see* `setup.txt`_
   `QUICK_NAVIGATION.renderObj`_                         :ref:`cObject <t3tsref:cobjects>`                                     no                      *see* `setup.txt`_
   `BREADCRUMB.renderObj`_                               :ref:`cObject <t3tsref:cobjects>`                                     no                      *see* `setup.txt`_
   `REFERENCES.renderObj`_                               :ref:`cObject <t3tsref:cobjects>`                                     no                      *see* `setup.txt`_
   ===================================================== ===================================================================== ======================= ==================


Property details
^^^^^^^^^^^^^^^^

.. only:: html

   .. contents::
      :local:
      :depth: 1


.. _ts-plugin-tx-restdoc-pi1-setup-BODY-image:

BODY.image.renderObj
""""""""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.setup.BODY.image.renderObj =` :ref:`cObject <t3tsref:cobjects>`

Setup to render the images within the documentation.


.. _ts-plugin-tx-restdoc-pi1-setup-TOC:

TOC.renderObj
"""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.setup.TOC.renderObj =` :ref:`cObject <t3tsref:cobjects>`

Setup to render the table of contents of the documentation.


.. _ts-plugin-tx-restdoc-pi1-setup-MASTER-TOC:

MASTER_TOC.renderObj
""""""""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.setup.MASTER_TOC.renderObj =` :ref:`cObject <t3tsref:cobjects>`

Setup to render the master table of contents of the documentation.


.. _ts-plugin-tx-restdoc-pi1-setup-RECENT:

RECENT.renderObj
""""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.setup.RECENT.renderObj =` :ref:`cObject <t3tsref:cobjects>`

Setup to render the list of chapters updated recently.


.. _ts-plugin-tx-restdoc-pi1-setup-QUICK-NAVIGATION:

QUICK_NAVIGATION.renderObj
""""""""""""""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.setup.QUICK_NAVIGATION.renderObj =` :ref:`cObject <t3tsref:cobjects>`

Setup to render the quick navigation (previous/next links).


.. _ts-plugin-tx-restdoc-pi1-setup-BREADCRUMB:

BREADCRUMB.renderObj
""""""""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.setup.BREADCRUMB.renderObj =` :ref:`cObject <t3tsref:cobjects>`

Setup to render the breadcrumb menu.


.. _ts-plugin-tx-restdoc-pi1-setup-REFERENCES:

REFERENCES.renderObj
""""""""""""""""""""

:typoscript:`plugin.tx_restdoc_pi1.setup.REFERENCES.renderObj =` :ref:`cObject <t3tsref:cobjects>`

Setup to render the list of references.

.. note::

   Menus are ``HMENU`` objects using the user function
   ``Causal\Restdoc\Menu\MenuProvider->makeMenuArray`` (type ``menu``, ``master_menu``,
   ``previous``, ``next``, ``breadcrumb``, ``rootline_breadcrumb`` or ``updated``). ``RECENT`` is
   computed from the modification time of the JSON files (options ``limit``, ``maxAge`` and
   ``excludeChapters``).


Fields of the quick navigation
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^

The ``renderObj`` of ``QUICK_NAVIGATION`` is rendered with the following fields: ``document`` (current
chapter, empty for the root document), ``home``, ``previous``, ``next``, ``parent``, ``index`` and
``source`` (each with ``_title``, ``_uri`` and ``_uri_absolute``) and the flags ``has_previous``,
``has_next``, ``has_parent``, ``has_index`` and ``has_source``. The field ``document`` lets you build
a language switcher between sibling documentations:

.. code-block:: typoscript

   plugin.tx_restdoc_pi1.setup.QUICK_NAVIGATION.renderObj.100 = TEXT
   plugin.tx_restdoc_pi1.setup.QUICK_NAVIGATION.renderObj.100 {
       value = Français
       typolink.parameter = 907
       typolink.additionalParams.stdWrap.cObject = TEXT
       typolink.additionalParams.stdWrap.cObject {
           field = document
           required = 1
           wrap = &tx_restdoc_pi1[doc]=|
       }
   }
