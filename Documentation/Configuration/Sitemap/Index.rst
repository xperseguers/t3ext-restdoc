.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*-

.. include:: ../../Includes.txt


.. _configuration-sitemap:

XML sitemap
-----------

The chapters of a documentation are not TYPO3 pages, thus not part of the ``pages`` sitemap of
EXT:seo. Add them as an additional sitemap, with their last modification date and their transparent URLs:

.. code-block:: typoscript

   plugin.tx_seo.config.xmlSitemap.sitemaps.restdocEnglish {
       provider = Causal\Restdoc\Sitemap\RestdocXmlSitemapDataProvider
       config {
           path = fileadmin/_rest/lionsbase/en/
           # UID of the page showing the documentation
           pageId = 906
           # defaultFile = index
           # comma-separated list of chapters to exclude
           # excludeChapters = Webmaster/Index
       }
   }

EXT:seo is optional. The table ``tx_restdoc_toc`` of previous versions is not used anymore.
