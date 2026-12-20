.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*-

.. include:: ../../Includes.txt


ModifySearchFormEvent
---------------------

:php:`\Causal\Restdoc\Event\ModifySearchFormEvent` modifies the search form (mode
``SEARCH``) before it is rendered.

``getJavaScriptFiles()`` / ``setJavaScriptFiles()``
   Scripts (``EXT:...``) loaded with the form, by default the script of the extension

``getAttributes()`` / ``setAttributes()``
   ``data-restdoc-*`` attributes of the container (index URL, URL patterns of the
   chapters, labels), read by the script
