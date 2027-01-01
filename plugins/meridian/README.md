# Meridian Theme

A journal theme for Open Journal Systems with two styles, its own theme dashboard and live preview.

- **Journal portal**: search in the header, a wide menu with titled columns, a featured article, an invitation and cards
  with the newest articles.
- **Sun and waves**: a bright banner with a sun, waves and elegant headings, links, steps and reasons to publish.

Choose the style under **Theme dashboard > Colours and type**. Texts stay when you change it.

**Works with** OJS 3.2, 3.3, 3.4 and 3.5, from one package. It is a child of the Default Theme, whose folder must stay in
`plugins/themes/default`. It does not have to be turned on.

## Install

1. In OJS open **Website > Plugins > Upload A New Plugin** and upload `meridian-1.1.0.0.tar.gz`.
   If the server refuses the upload, extract the package to `plugins/themes/meridian` and run
   `php lib/pkp/tools/installPluginVersion.php plugins/themes/meridian/version.xml`.
2. Turn on **Meridian Theme** in the plugin list.
3. Choose **Meridian Theme** under **Website > Appearance > Theme** and save.
4. Open **Theme dashboard** in the OJS menu. In OJS 3.2 it is under **Settings**.

After an update, use **Administration > Clear Template Cache**.

## What the dashboard sets

Style, wide menu, featured article, article cards, topics, collections, colours, text and heading fonts, corners, sun and waves, logo and images, top bar, header with the journal name,
banner with the latest cover, a photo or links, steps to publish, reasons and numbers, questions and answers, invitation, footer, search, call for papers, sidebar and
custom blocks, widgets, editors and reviewers, citations, indexing, additional content, journal details, information and privacy texts, announcements,
lists, CSS, and copy and reset. The preview shows changes before they are saved.

Only Journal Managers can open it. Custom blocks need the Custom Block Manager plugin that comes with OJS.

## Editors, reviewers, widgets and citations

- **Editors and reviewers** are two separate lists of cards with photo, institution, country and profile links.
  Names can be imported from a page you already have. Editors appear on the editorial page of OJS and, if you like,
  on the home page. Reviewers appear on `/peerReviewers`. Either list can also take the place of the text of a page
  made under Website > Setup > Navigation or with the Static Pages plugin. That text is kept.
- **Widgets**: journal issue, quick actions, journal menu, author diversity, news, keywords, most accessed,
  editorial board, published volumes, visitors, Google Scholar citations, Scopus citations, and poster.
  Turn them on and order them under **Sidebar**. What they show is set under **Widgets**.
- **Citations**: Scopus numbers and the list of cited articles are read from Scopus pages that you save as PDF.
  The PDF is read in your browser and is not uploaded. The public page is `/scopusCitations`.

## Your own HTML

- Styles written in a page, a block or the footer always win over the theme, so a design looks as its author made it.
  HTML without styles gets the look of the theme.
- Missing or extra closing tags no longer move the sidebar or the footer. Wide tables can be scrolled.
- Lists of links in a custom block become a menu. A list inside a list opens and closes.
- Common Bootstrap 3 and 4 class names (row, col, card, panel, alert, btn, table) are supported.
- **Pages made for another theme** often hold only class names, while the styles are in that theme. Meridian finds those
  styles in the themes that are installed and shows them in your colours. Open each page once before you delete the old
  theme: what was found is stored. Turn this off under **Advanced**.

## Coming from Octavo Theme

Open **Copy and reset** and click **Bring the content**. Texts, editors, reviewers, citations, widgets and links come
along. Colours and fonts stay as they are in Meridian. Both themes can be installed at the same time.

## Good to know

- Country flags come from flagcdn.com. Without a connection to it the country is still shown in words or as a code.

- Fonts come from Google Fonts. Choose **Device font** to load nothing from outside.
- Settings stay when OJS or the theme is updated.
- The `cache` folder of OJS must be writable for the live preview, as OJS itself needs.

## Licence

GNU General Public License v3. See `LICENSE`.

Includes PDF.js by Mozilla (Apache License 2.0), see `js/vendor/pdfjs.LICENSE`. It is loaded only in the dashboard,
when a Scopus PDF is opened.
