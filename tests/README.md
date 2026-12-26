# Regression tests

`claim-dates.test.js` checks the date engine and the state data. It needs only Node:

    node --test tests/claim-dates.test.js

`site.test.js` drives the real pages in a browser. It needs Playwright and a
WordPress site running this theme (a local one; Google Analytics requests are
captured and blocked, and the outcome survey is never submitted):

    BASE_URL=http://127.0.0.1:8099 node --test tests/site.test.js

Set `NODE_PATH` if Playwright is installed globally.
