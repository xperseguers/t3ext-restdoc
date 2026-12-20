.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*- with BOM.

.. include:: ../Includes.txt


.. _known-problems:

Known problems
==============

- Only the local file system is supported: either a path relative to the public
  directory or a folder of a FAL storage using the "Local" driver. Other
  (remote) storages are not supported.

- The search needs JavaScript. The excerpts of the results are read from the
  JSON files of the chapters, which must therefore be accessible from the web
  (otherwise only the titles are shown); as the index contains stemmed terms,
  the excerpt may not show the very word that was searched for.

- Chapters of a documentation that do not exist anymore after an update
  answer with a 404, there is no automatic redirection to a new location.

.. note::

   Please use the extension's bug tracker on GitHub to report bugs:
   https://github.com/xperseguers/t3ext-restdoc/issues
