.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*-

.. include:: ../../Includes.txt


.. _development-events:

PSR-14 events
=============

The hooks of previous versions (``renderHook``, ``makeMenuArrayHook``,
``quickNavigationHook`` and ``searchFormHook``) have been replaced by PSR-14
events. Register a listener the usual way:

.. code-block:: php

   use Causal\Restdoc\Event\ModifyOutputEvent;
   use TYPO3\CMS\Core\Attribute\AsEventListener;

   #[AsEventListener]
   final class MyListener
   {
       public function __invoke(ModifyOutputEvent $event): void
       {
           $event->setOutput(str_replace('foo', 'bar', $event->getOutput()));
       }
   }

.. toctree::
   :maxdepth: 1
   :titlesonly:

   ModifyOutputEvent
   ModifyMenuEntriesEvent
   ModifyQuickNavigationEvent
   ModifySearchFormEvent

====================================== ====================================================
Event                                  Replaces
====================================== ====================================================
``ModifyOutputEvent``                  ``renderHook`` (``postProcessOutput``)
``ModifyMenuEntriesEvent``             ``makeMenuArrayHook`` (``postProcessMakeMenuArray``)
``ModifyQuickNavigationEvent``         ``quickNavigationHook`` (``postProcessQUICK_NAVIGATION``)
``ModifySearchFormEvent``              ``searchFormHook`` (``preProcessSEARCH``)
====================================== ====================================================
