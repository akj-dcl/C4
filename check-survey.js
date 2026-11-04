import puppeteer from 'puppeteer';

(async () => {
    try {
        const browser = await puppeteer.launch();
        const page = await browser.newPage();
        
        page.on('console', msg => console.log('PAGE LOG:', msg.text()));
        page.on('pageerror', error => console.log('PAGE ERROR:', error.message));
        page.on('requestfailed', request => console.log('REQUEST FAILED:', request.url(), request.failure().errorText));

        // Let's just login first to get the session? No, just visit and see if there are any immediate syntax errors.
        await page.goto('http://forum_sdp.test/surveys/1/edit', { waitUntil: 'networkidle2' });
        
        await browser.close();
    } catch (e) {
        console.error(e);
    }
})();
