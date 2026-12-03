# Build a page

You need [Git](https://git-scm.com/downloads) and [Node.js 24](https://nodejs.org/en/download). You don't need PHP or a database, because the preview opens every page with invented data. [README.md](README.md) explains how to run the whole site.

## Open the preview

```sh
git clone https://github.com/integrando-impatech/integrando.git
cd integrando
npm install
npm run preview:pages
```

Your browser opens <http://localhost:5174>, which lists all pages and their examples. A page reloads when you save its file. The forms answer, and they save nothing.

## Change a page

1. Read the ticket. It names the page, its address and what the page must do.
2. Find the files of the page.

   | File | What it has |
   |---|---|
   | `resources/js/pages` | One file for each page. |
   | `resources/js/types/pages.ts` | The data that each page receives and the data that each form sends. |
   | `preview/examples` | The invented data of each page, for every state that matters. |
   | `resources/js/components` | The shared parts. |
   | `resources/js/routes.ts` | The addresses. |

3. Build the page with the shared parts. <http://localhost:5174/componentes> shows each part in all its states. If two pages need the same new part, add it to `resources/js/components` and to `preview/Parts.tsx`.
4. Check every example of the page: empty, full and with errors in the fields. When a state has no example, add one.
5. Run the checks.

   ```sh
   npm run types
   npm run style:fix
   npm run build
   ```

The types belong to the server and to the page. If you need to change a type, change the PHP code that sends the data in the same pull request, or ask someone to do it.

## Check the result by hand

The pages have no automated browser tests, so you check these points.

- The page works at 390 and 1280 pixels, and it never scrolls sideways. In the developer tools of the browser, use the device toolbar to set the width.
- You can use the whole page with only the keyboard.
- A field with an error says what to do.

## Open the pull request

Add screenshots of the new page beside the old page, at 390 and 1280 pixels.

**Use invented data only.** Real data includes minors, and this repository is public. Never put a real name, email address, phone number or message in the code, in an example or in a screenshot (the public project history on the timeline is the only exception, naming the people who started the project). Invented addresses end in `@example.com`. Take the screenshots of the new page in the preview. If an old page shows a real person, cover the data before you publish the image.

## Check staging

A page and its server code have separate tickets. The person who merges the second ticket checks the full path on staging, with the invented accounts.
