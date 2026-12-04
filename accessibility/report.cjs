const fs = require('node:fs');
const { createHtmlReport } = require('axe-html-reporter');

const results = JSON.parse(fs.readFileSync('var/axe-results/login.json', 'utf8'));
createHtmlReport({
    results,
    options: { outputDir: 'var/axe-core-html-report', reportFileName: 'index.html' },
});
