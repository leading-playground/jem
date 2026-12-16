<?php
/** Add a fictional concert programme to a fresh JEM snapshot. SPDX-License-Identifier: GPL-2.0-or-later */
defined('_JEXEC') or die;

use Joomla\Archive\Archive;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\Folder;

final class Files_GigLabInstallerScript
{
    public function install(): bool
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $users = $db->setQuery('SELECT id FROM #__users LIMIT 2')->loadColumn();
        if (!Factory::getApplication()->isClient('cli') || count($users) !== 1
            || $db->setQuery('SELECT COUNT(*) FROM #__jem_events')->loadResult()
            || $db->setQuery('SELECT COUNT(*) FROM #__jem_venues')->loadResult()
            || $db->setQuery('SELECT COUNT(*) FROM #__jem_cats_event_relations')->loadResult()
            || (int) $db->setQuery('SELECT COUNT(*) FROM #__jem_categories')->loadResult() !== 2
            || $db->setQuery('SELECT alias FROM #__jem_categories WHERE id = 2')->loadResult() !== 'uncategorised') {
            throw new RuntimeException('Gig Lab needs the default JEM categories and an empty calendar in a fresh single-user CLI build.');
        }

        $concerts = [
            [12, 'Sunset Sessions', 'event-alternative-night.webp', 'An acoustic guitar duo opens the season with close harmonies and new songs.'],
            [24, 'Copper Strings', 'event-rock-punk.webp', 'A four-piece rock band blends bright guitar riffs with a live brass section.'],
            [36, 'Afterglow Live', 'event-electronic-beats.webp', 'Live synths, looped vocals and a drummer bring the concert series to a close.'],
        ];
        $this->images(array_column($concerts, 2));
        $this->presentation($db);

        $category = (object) [
            'id' => 2, 'catname' => 'Concerts', 'title' => 'Concerts', 'alias' => 'concerts', 'path' => 'concerts',
            'description' => '<p>Three live performances at the Lantern Room.</p>', 'color' => '#5824c4',
        ];
        $db->updateObject('#__jem_categories', $category, 'id');

        $common = ['published' => 1, 'access' => 1, 'language' => '*', 'created_by' => (int) $users[0], 'version' => 1];
        $venue = (object) ($common + [
            'venue' => 'The Lantern Room', 'alias' => 'the-lantern-room', 'city' => 'Windhoek', 'country' => 'NA',
            'timezone' => 'Africa/Windhoek', 'capacity' => 180, 'locimage' => 'venue-douala.webp',
            'locdescription' => '<p>A fictional 180-seat music hall in Windhoek. Doors open 30 minutes before each show.</p>',
        ]);
        $db->insertObject('#__jem_venues', $venue, 'id');

        $utc = new DateTimeZone('UTC');
        $first = new DateTimeImmutable('next Saturday 19:30', new DateTimeZone($venue->timezone));
        foreach ($concerts as $index => [$weeks, $title, $image, $intro]) {
            $start = $first->modify("+$weeks weeks");
            $end = $start->modify('+90 minutes');
            $event = (object) ($common + [
                'title' => $title, 'alias' => strtolower(str_replace(' ', '-', $title)), 'locid' => $venue->id,
                'introtext' => '<p>' . $intro . '</p>', 'fulltext' => '<p>This concert is fictional. No tickets are available.</p>',
                'datimage' => $image, 'created_by_alias' => '', 'metadata' => '{}', 'attribs' => '{}',
                'dates' => $start->format('Y-m-d'), 'times' => $start->format('H:i:s'),
                'enddates' => $end->format('Y-m-d'), 'endtimes' => $end->format('H:i:s'),
                'timezone_mode' => 'venue', 'start_utc' => $start->setTimezone($utc)->format('Y-m-d H:i:s'),
                'end_utc' => $end->setTimezone($utc)->format('Y-m-d H:i:s'),
            ]);
            $db->insertObject('#__jem_events', $event, 'id');
            $link = (object) ['catid' => $category->id, 'itemid' => $event->id, 'ordering' => $index + 1];
            $db->insertObject('#__jem_cats_event_relations', $link);
        }
        return true;
    }

    private function presentation(DatabaseInterface $db): void
    {
        // Use Cassiopeia's native style hook and main navigation position.
        $css = JPATH_ROOT . '/media/templates/site/cassiopeia/css/user.css';
        if (file_exists($css) || !copy(__DIR__ . '/user.css', $css)) {
            throw new RuntimeException('Gig Lab needs a fresh Cassiopeia template without an existing user.css.');
        }
        $db->setQuery("UPDATE #__modules SET position = 'menu' WHERE client_id = 0 AND module = 'mod_menu' AND position = 'sidebar-right'")->execute();
        $db->setQuery("UPDATE #__modules SET published = 0 WHERE client_id = 0 AND module = 'mod_login' AND position = 'sidebar-right'")->execute();
        foreach (['showeventimage' => '1', 'showcity' => '0', 'showcat' => '0', 'formatShortDate' => 'D j M Y', 'timename' => ''] as $name => $value) {
            $setting = (object) ['keyname' => $name, 'value' => $value];
            $db->updateObject('#__jem_config', $setting, 'keyname');
        }
    }

    private function images(array $concerts): void
    {
        // Only copy the four selected photos from JEM 5.0.1. Never run its bulk sample SQL.
        $source = JPATH_ADMINISTRATOR . '/components/com_jem/assets/sampledata.zip';
        if (!is_file($source) || hash_file('sha256', $source) !== 'd9312d2b715a626cc5617468335c4cefada7286d481e3913dcf122752eb29561') {
            throw new RuntimeException('Install JEM 5.0.1 with its original sample archive before Gig Lab.');
        }
        $tmp = JPATH_ROOT . '/tmp/giglab-' . bin2hex(random_bytes(8));
        try {
            if (!(new Archive())->extract($source, $tmp)) {
                throw new RuntimeException('Could not unpack the JEM sample photos.');
            }
            foreach (['events' => $concerts, 'venues' => ['venue-douala.webp']] as $folder => $files) {
                foreach ($files as $file) {
                    $target = JPATH_ROOT . '/images/jem/' . $folder . '/' . $file;
                    if (file_exists($target) || !copy($tmp . '/' . $file, $target)) {
                        throw new RuntimeException('Cannot add the JEM photo ' . $file . '.');
                    }
                }
            }
        } finally {
            if (is_dir($tmp)) {
                Folder::delete($tmp);
            }
        }
    }
}
