.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*-

.. include:: ../Includes.txt


.. _development:

Development
===========

This chapter describes the internals of the restdoc extension to let you extend it
easily. The extension is a lightweight USER plugin (no Extbase) built from small,
dependency-injected services.

.. toctree::
   :maxdepth: 2
   :titlesonly:

   Architecture
   Events/Index
   Testing


.. _development-extending:

Extending even more
-------------------

In case you want to really extend the output, you may want to take a whole
different approach and only take advantage of the internal Sphinx JSON reader
(:php:`\Causal\Restdoc\Reader\SphinxJson`) but create the plugin on your own, possibly
using Extbase instead of the plugin we provide. The services listed in
:ref:`development-architecture` are all injectable.

In that case, be sure to have a look at this project to inspire from:
https://github.com/xperseguers/t3ext-docstypo3org
