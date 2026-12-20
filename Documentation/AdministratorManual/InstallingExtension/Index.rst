.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*- with BOM.

.. include:: ../../Includes.txt


.. _admin-manual-install:

Installing the extension
------------------------

There are a few steps necessary to install the Sphinx Documentation Viewer
Plugin extension. If you have installed other extensions in the past, you will
run into little new here.


.. _admin-manual-install-em:

Install the extension from Extension Manager
^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^

The Sphinx Documentation Viewer Plugin extension can ben installed through the
typical TYPO3 installation process using the Extension Manager.

With Composer: ``composer require causal/restdoc``. The extension supports TYPO3 v13 and v14.

.. note::

   Upgrading from a version for TYPO3 v11 or earlier? The plugin is now a dedicated content type
   (``restdoc_pi1``) instead of a "General Plugin" (``list_type``), the hooks are PSR-14 events
   and the custom ``RestdocPlugin`` routing enhancer, RealURL and the table ``tx_restdoc_toc`` are
   gone. See :ref:`configuration-routing` and :ref:`development-events`.

   Run the upgrade wizard "[EXT:restdoc] Migrate plugin to dedicated CType" (Admin Tools > Upgrade >
   Upgrade Wizard, or ``vendor/bin/typo3 upgrade:run restdocPluginCType``) **before** removing the
   unused field ``list_type`` from the database: it converts the content elements (also deleted,
   hidden or versioned ones) and the permissions of the backend groups. The settings stored in the
   FlexForm are unchanged.


.. _admin-manual-install-routing:

Configure Routing
^^^^^^^^^^^^^^^^^

Documentation chapters are transparent parts of the URL of the page carrying the plugin. This
requires a small routing configuration in the site configuration, see :ref:`configuration-routing`.
