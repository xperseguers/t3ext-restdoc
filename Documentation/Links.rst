.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*- with BOM.

.. include:: Includes.txt


.. _links:

Links
-----

:TER:
   https://extensions.typo3.org/extension/restdoc

:Packagist:
   https://packagist.org/packages/causal/restdoc

:Bug Tracker:
   https://github.com/xperseguers/t3ext-restdoc/issues

:Git Repository:
   https://github.com/xperseguers/t3ext-restdoc

:Translation:
   https://crowdin.com/project/typo3-extension-restdoc

:Contact:
   `@xperseguers <https://github.com/xperseguers>`__


.. _links-how-to-contribute:

How to contribute
^^^^^^^^^^^^^^^^^

This extension is using the same contribution workflow as for TYPO3 Core, but
with GitHub PRs for the review process. Please read more about the workflow in
the
`TYPO3 Contribution Guide <https://docs.typo3.org/typo3cms/ContributionWorkflowGuide/>`__.


.. _links-how-to-contribute-rules:

Contribution rules
""""""""""""""""""

- There must be an issue in the project's bug tracker explaining the problem /
  the suggested enhancement
- Coding guidelines (PHP-CS-Fixer), PHPStan and the tests (``composer cs``,
  ``composer stan``, ``composer test``, ``composer test-functional``) must pass
- Commit message complies to the `format used by TYPO3`_ (the "releases:" line
  is useless here)
- Unique logical change per patch [#]_

.. _format used by TYPO3: https://docs.typo3.org/m/typo3/guide-contributionworkflow/master/en-us/Appendix/CommitMessage.html#commitmessage


.. rubric:: Footnotes

.. [#] The term "patch" is used in the sense of "patch set" in Gerrit, and may
   be the result of multiple (amended) commits.
