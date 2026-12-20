.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*-

.. include:: ../../Includes.txt


ModifyOutputEvent
-----------------

:php:`\Causal\Restdoc\Event\ModifyOutputEvent` post-processes the general output of
the plugin, whatever the mode, before it is wrapped by either your custom
:typoscript:`baseWrap` or the standard base class:

.. code-block:: html

   <div class="tx-restdoc-pi1">
       ...
   </div>

``$event->mode``
   The plugin's mode

``$event->documentRoot``
   Absolute path to the documentation's root

``$event->document``
   Current document, e.g. ``General/Introduction/Architecture/``

``getOutput()`` / ``setOutput()``
   The output of the plugin
