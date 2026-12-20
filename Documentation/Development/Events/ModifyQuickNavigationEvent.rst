.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*-

.. include:: ../../Includes.txt


ModifyQuickNavigationEvent
--------------------------

:php:`\Causal\Restdoc\Event\ModifyQuickNavigationEvent` modifies the fields available
to the TypoScript rendering (``setup.QUICK_NAVIGATION.renderObj``, see
:ref:`ts-plugin-tx-restdoc-pi1-setup`) as well as the ``<link rel="...">`` tags added to
the page header.

``getData()`` / ``setData()``
   Fields: ``document`` (current chapter), ``home_*``, ``previous_*``, ``next_*``,
   ``parent_*``, ``index_*`` and ``source_*`` (each with ``_title``, ``_uri`` and
   ``_uri_absolute``) and the flags ``has_previous``, ``has_next``, ``has_parent``,
   ``has_index`` and ``has_source``
