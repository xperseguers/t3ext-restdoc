/*
 * EXT:restdoc - client-side search within a Sphinx documentation (searchindex.json) and highlighting of the
 * search terms in the chapters. No dependency (neither jQuery nor the scripts of the Sphinx theme).
 *
 * The search form (mode SEARCH) is rendered by the plugin as
 *
 *   <div class="tx-restdoc-pi1 restdoc-search" data-restdoc-index="/fileadmin/.../searchindex.json"
 *        data-restdoc-url="/.../RESTDOCCHAPTER.html" data-restdoc-url-root="/....html"> ... </div>
 *
 * The query is stored in the fragment ("#q=...") of the search page. Search results link to "<chapter>#restdoc-highlight=<terms>", the fragment never reaches the server (thus no cHash).
 */
(function (root) {
    'use strict';

    var CHAPTER_PLACEHOLDER = 'RESTDOCCHAPTER';
    var QUERY_PREFIX = '#q=';
    var HIGHLIGHT_PREFIX = '#restdoc-highlight=';

    function tokenize(query) {
        return (query || '').toLowerCase().split(/[^\p{L}\p{N}_]+/u).filter(function (word) {
            return word.length > 1;
        });
    }

    /**
     * Terms of the index are stemmed (in a language-dependent manner we cannot reproduce here), thus we match the
     * query words against the stems by prefix, in both directions.
     */
    function matchScore(key, word) {
        if (key === word) {
            return 3;
        }
        if (key.length >= 3 && word.indexOf(key) === 0) {
            return 2;
        }
        if (word.length >= 3 && key.indexOf(word) === 0) {
            return 1;
        }
        return 0;
    }

    function collect(table, word, weight, scores) {
        Object.keys(table || {}).forEach(function (key) {
            var score = matchScore(key, word);
            if (score === 0) {
                return;
            }
            var docs = table[key];
            (Array.isArray(docs) ? docs : [docs]).forEach(function (doc) {
                scores[doc] = Math.max(scores[doc] || 0, score * weight);
            });
        });
    }

    /**
     * @param {{docnames: string[], titles: string[], terms: Object, titleterms: Object}} index
     * @param {string} query
     * @returns {{words: string[], results: {docname: string, title: string, score: number}[]}}
     */
    function search(index, query) {
        var words = tokenize(query);
        var combined = null;

        words.forEach(function (word) {
            var scores = {};
            collect(index.terms, word, 1, scores);
            collect(index.titleterms, word, 5, scores);
            if (combined === null) {
                combined = scores;
            } else {
                // All the words must be found
                Object.keys(combined).forEach(function (doc) {
                    if (scores[doc] === undefined) {
                        delete combined[doc];
                    } else {
                        combined[doc] += scores[doc];
                    }
                });
            }
        });

        var results = Object.keys(combined || {}).map(function (doc) {
            return {docname: index.docnames[doc], title: index.titles[doc], score: combined[doc]};
        });
        results.sort(function (a, b) {
            return b.score - a.score || a.title.localeCompare(b.title);
        });

        return {words: words, results: results};
    }

    function chapterUrl(container, docname) {
        var rootDocument = container.getAttribute('data-restdoc-root-document') || 'index';
        if (docname.toLowerCase() === rootDocument.toLowerCase()) {
            return container.getAttribute('data-restdoc-url-root');
        }
        return container.getAttribute('data-restdoc-url').replace(CHAPTER_PLACEHOLDER, docname);
    }

    function initSearch(container) {
        var form = container.querySelector('form');
        var input = container.querySelector('input[name="q"]');
        var output = container.querySelector('.restdoc-search-results');
        var status = container.querySelector('.restdoc-search-status');
        var message = function (key) {
            return container.getAttribute('data-restdoc-label-' + key) || '';
        };
        var indexPromise = null;

        function loadIndex() {
            if (indexPromise === null) {
                indexPromise = fetch(container.getAttribute('data-restdoc-index'), {credentials: 'same-origin'}).then(function (response) {
                    if (!response.ok) {
                        throw new Error(response.statusText);
                    }
                    return response.json();
                });
            }
            return indexPromise;
        }

        function run(query) {
            output.textContent = '';
            if (tokenize(query).length === 0) {
                status.textContent = '';
                return;
            }
            status.textContent = message('searching');
            loadIndex().then(function (index) {
                var found = search(index, query);
                var list = document.createElement('ul');
                found.results.forEach(function (result) {
                    var item = document.createElement('li');
                    var link = document.createElement('a');
                    link.href = chapterUrl(container, result.docname) + HIGHLIGHT_PREFIX + encodeURIComponent(found.words.join(' '));
                    link.textContent = result.title;
                    item.appendChild(link);
                    list.appendChild(item);
                });
                output.appendChild(list);
                status.textContent = found.results.length === 0
                    ? message('no-results')
                    : message('results').replace('%d', String(found.results.length));
            }).catch(function () {
                status.textContent = message('error');
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            // The query is kept in the fragment: a query string would require a cHash
            window.history.replaceState(null, '', window.location.pathname + window.location.search + QUERY_PREFIX + encodeURIComponent(input.value));
            run(input.value);
        });

        var initial = window.location.hash.indexOf(QUERY_PREFIX) === 0
            ? decodeURIComponent(window.location.hash.substring(QUERY_PREFIX.length))
            : '';
        if (initial) {
            input.value = initial;
            run(initial);
        }
    }

    function highlight(container, words) {
        var pattern = new RegExp('(' + words.map(function (word) {
            return word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }).join('|') + ')', 'giu');
        var walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT, {
            acceptNode: function (node) {
                return node.parentNode.closest('script, style, mark, textarea')
                    ? NodeFilter.FILTER_REJECT
                    : NodeFilter.FILTER_ACCEPT;
            }
        });
        var nodes = [];
        while (walker.nextNode()) {
            nodes.push(walker.currentNode);
        }
        nodes.forEach(function (node) {
            pattern.lastIndex = 0;
            if (!pattern.test(node.nodeValue)) {
                return;
            }
            pattern.lastIndex = 0;
            var fragment = document.createDocumentFragment();
            node.nodeValue.split(pattern).forEach(function (part, i) {
                if (i % 2 === 1) {
                    var mark = document.createElement('mark');
                    mark.className = 'restdoc-highlight';
                    mark.textContent = part;
                    fragment.appendChild(mark);
                } else if (part !== '') {
                    fragment.appendChild(document.createTextNode(part));
                }
            });
            node.parentNode.replaceChild(fragment, node);
        });
    }

    function init() {
        document.querySelectorAll('.restdoc-search[data-restdoc-index]').forEach(initSearch);

        if (window.location.hash.indexOf(HIGHLIGHT_PREFIX) === 0) {
            var words = tokenize(decodeURIComponent(window.location.hash.substring(HIGHLIGHT_PREFIX.length)));
            var container = document.querySelector('.tx-restdoc-pi1, main') || document.body;
            if (words.length > 0 && container) {
                highlight(container, words);
            }
            window.history.replaceState(null, '', window.location.pathname + window.location.search);
        }
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = {search: search, tokenize: tokenize};
    } else {
        root.RestdocSearch = {search: search};
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    }
}(typeof window !== 'undefined' ? window : this));
