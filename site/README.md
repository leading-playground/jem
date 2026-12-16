# Gig Lab · JEM on Joomla 6

[Open Gig Lab](https://jem.leading.name/) to try [JEM 5.0.1](https://github.com/jemproject/JEM-Project/releases/tag/v5.0.1-stable) in your browser. This is an independent demonstration. The venue and concerts are fictional.

1. In the JEM dashboard, choose **Events** and edit **Sunset Sessions**. Change the start time and save.
2. Choose **Site** to check the updated concert list. Open **Venues** and select **The Lantern Room** to see the programme for that venue.
3. Choose **Admin** to keep editing. **Reset** discards your local changes and restores the published snapshot.

The [recipe](deploys/jem.json) installs JEM and a [small installer](installer/script.php) in a fresh, single-user CLI build. The installer renames the default category to Concerts, adds one venue and three events, and copies four photos from JEM’s sample archive. JEM also supplies the logo and favicon. Registration is off.

The installer moves the main menu to Cassiopeia’s navigation bar, unpublishes the sidebar login module and copies [user.css](installer/user.css) into Cassiopeia’s CSS folder. Edit this file to change the poster layout or colours. Rebuild the installer after editing it.

Shows start at 19:30 in Windhoek on Saturdays 12, 24 and 36 weeks after the first Saturday following the build. Rebuild periodically to keep all three shows in the future. Reset restores the original dates.

To change the programme, edit the installer and run `bash site/installer/build.sh` with Info-ZIP on Linux. Copy the printed SHA-256 into the second extension in the recipe and commit the source, ZIP and recipe together. Keep the custom files in `site/` so you can sync the [Playground engine](https://github.com/joomengine/playground) separately.

## Local preview

![Administrator on a fresh launch](screenshots/admin.png)

![Public home page after selecting Site](screenshots/site.png)

## Publish this fork

1. Keep the changes on `main` inside `site/`. Leave the root README and upstream workflows unchanged.
2. Set **Settings → Pages → Source** to **GitHub Actions**. Set the custom domain and wait for **Enforce HTTPS**. Keep Actions disabled until the domain is ready.
3. Use the organisation variable `PLAYGROUND_FORK_PAGES=true`. Check that the [published engine](https://playground.joomengine.org/src/site-features.mjs) includes the `immediate` and `toolbarReset` settings from [Playground #36](https://github.com/joomengine/playground/pull/36).
4. Enable **Publish fork playground**. Choose **Run workflow** on `main` for the first deployment. Open the URL under **Settings → Pages** after both jobs pass.

The four-hour publishing check picks up new Playground engines. Visitors keep their local data until they confirm a reset.

## Keep this demo current

[site/updates.json](updates.json) opts this demo into updates. [site/acceptance.json](acceptance.json) sets the browser checks. With `PLAYGROUND_FORK_PAGES=true`, enable **Refresh fork extensions** and **Sync fork with Playground** once those upstream workflows reach your fork.

The validated baseline is in [packages/](packages/). Builds check the SHA-256 of each archived ZIP and reuse matching demo ZIPs in `site/installer/`. Refresh runs check JEM’s `pkg_jem_v` release ZIP on GitHub daily for stable updates. A temporary checkout must restore the demo, show **JEM Control Panel** in Admin and **Sunset Sessions** on Site, then return to Admin after Reset. Only passing changes reach `main` and trigger publication. A failed candidate leaves the working version in place.

With `"sync": true`, the fork checks upstream `main` every four hours and preserves `site/`. Set `PLAYGROUND_FORK_SYNC=false` to stop scheduled merges. For workflow changes, sync manually or supply the `PLAYGROUND_SYNC_TOKEN` secret with Contents and Workflows write access.

[How to customise the site folder](https://github.com/joomengine/playground/blob/main/docs/fork-playground.md)
