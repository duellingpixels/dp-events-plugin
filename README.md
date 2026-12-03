# DP Events

A WordPress plugin for event registration. You create events in the WordPress admin, place a registration form on any page with a block, and manage the people who register. Registrants get a confirmation email with a calendar file.

Version 1.4.2.

## What it does

**Events**

- Adds an "Events" section to the WordPress admin. Each event has a title, featured image, description, one or more sessions (start, end, room), a capacity, and an on/off switch for registration.
- An event can have an optional registration close date. After that date new registrations are refused and the form shows as closed.
- A multi-venue event is one "parent" event with a separate "location" event under it for each venue (or an online location). Each location has its own capacity, timezone and registrations. A location uses the parent's sessions unless it has its own.
- Each event can have custom questions on its form: text, long text, dropdown, or radio buttons. Questions can be marked required.

**Blocks**

- **Event Registration**: a registration form for one event. You choose whether to show the title, sessions, description, featured image and spots remaining, the button style, and an optional page to redirect to after a successful registration.
- **Multi-Venue Event Registration**: the visitor picks a location, then registers for it. A link with `?location=` followed by the location's slug selects that location in advance.
- **Events List**: cards for upcoming events, past events, or both, in one to four columns. A multi-venue event shows as one card. If an event has a "Promotional / landing page URL", its card links there. Links to other websites open in a new tab.

**Registration**

- One registration per email address per event. A second attempt is told they are already registered.
- Capacity is enforced per event (0 means unlimited). When an event is full, new people join a waitlist, or are turned away if the waitlist is switched off for that event.
- Every confirmation email includes a cancel link. The link opens a page with a "Cancel my registration" button, and the registration is cancelled only when that button is pressed. When a confirmed person cancels, the person who has waited longest is moved up and emailed.
- The form has a hidden honeypot field, and each IP address is limited to five attempts per event every ten minutes. An attempt is counted only after the other checks have passed (see Limits).

**Emails**

- Confirmation email with a calendar file (`.ics`, one entry per session), "add to Google" and "add to Outlook" links, the venue or join link, and a cancel link.
- Waitlist email, and a "a spot opened up" email when someone is moved off the waitlist.
- Optional reminder email to confirmed registrants a set number of hours before the first session. New events start with the default from Events > Settings (24 hours unless you change it). Set an event's reminder to 0 to turn it off.
- Each event can have its own wording for the confirmation, waitlist and reminder emails, with the placeholders `{first_name}`, `{event_title}` and `{cancel_link}`.
- A theme can replace an email layout by adding `dp-events/emails/confirmation.php`, `waitlist.php` or `reminder.php`.

**Managing registrations**

- Events > Registrations lists every event with its confirmed and waitlist counts.
- For one event you can filter by status (and by location for a multi-venue event), search by name or email, resend an email, cancel a registration, export a CSV file, and send one email to all confirmed attendees. A parent event's CSV covers all of its locations, with a column for each location's custom questions. Cells that start with `=`, `+`, `-` or `@` are exported with a leading single quote so a spreadsheet does not run them as formulas.
- An event with confirmed or waitlisted registrations cannot be moved to the bin or deleted.
- Registrations are included in the WordPress personal data export and erase tools. The export holds the event, name, email and status only (see Limits).
- Administrators, Editors and Shop Managers can manage events and registrations. Only users who can manage site options can open Events > Settings.

## What it needs

- WordPress 6.5 or later
- PHP 8.2 or later

The block files in `build/` are included, so there is no build step.

### Optional companion plugin: DP Email Newsletter

DP Events works on its own. If the separate DP Email Newsletter plugin is active on the same site (it is not included here), DP Events also:

- wraps its emails in that plugin's email header and footer;
- can show a Cloudflare Turnstile check on an event's form, using the Turnstile keys saved in that plugin;
- can add a registrant who ticks the newsletter box to that plugin's list as a "pending" subscriber (see Limits);
- can give that registrant a tag, set per event or location (needs DP Email Newsletter 2.8.6 or later).

## Install

1. Download this repository as a zip file, or clone it.
2. Put the folder in `wp-content/plugins/` and name it `dp-events`. Or make a zip of the `dp-events` folder and upload it under Plugins > Add New Plugin > Upload Plugin.
3. Activate **DP Events** on the Plugins screen. Activation creates four database tables for sessions, registrations, registration answers and capacity counts.

## Use

1. Go to Events > Add New. Enter a title, add at least one session, tick "Registration open", and publish.
2. Edit the page where the form should appear. Add the **Event Registration** block and pick the event.
3. For a multi-venue event: tick "This is a multi-venue parent" on the event and save. Add each location in the "Locations" box, then open and publish each location. Add the **Multi-Venue Event Registration** block to a page and pick the parent event.
4. To list events on a page, add the **Events List** block.
5. See who has registered under Events > Registrations.

## Limits

- **Without DP Email Newsletter there is no Turnstile check.** The only spam protection is the honeypot field and the limit of five attempts per IP address per event every ten minutes. The "Require Cloudflare Turnstile" tick box on an event does nothing in that case.
- **Without DP Email Newsletter an admin notice says so.** Each user can dismiss it with its "Dismiss" link. The same status stays visible under Events > Settings. Emails are sent with the standard WordPress mail function. The notice says newsletter opt-in "is disabled". The form still shows the "Subscribe to our newsletter" tick box, and the tick is still saved with the registration.
- **The attempt limit counts only requests that pass the other checks.** A request that fails the honeypot, the Turnstile check, the closed check, the email or name check or a custom question check does not use up one of the five attempts. The limit goes by the address the server sees. Behind a proxy or CDN that may be the proxy's address, shared by many visitors.
- **The form needs JavaScript.** With JavaScript off in the visitor's browser, the registration form does not work.
- **Events are public pages.** Each event has its own address, `/events/` followed by the event's slug. The plugin has no page layout of its own for that address, so what a visitor sees there depends on the theme. An Events List card links to that address unless the event has a "Promotional / landing page URL".
- **Do not pick a multi-venue parent in the Event Registration block.** The block's event picker lists every published event, including multi-venue parents and their locations. If a parent is picked, a visitor who submits the form is told "Please choose a location to register for." Use the Multi-Venue Event Registration block for a parent.
- **Raising capacity does not move anyone off the waitlist.** A waitlisted person is moved up only when a confirmed person cancels. After a capacity increase, the next new registrant takes the free place ahead of the people already waiting.
- **The newsletter tick box does not create an active subscriber.** The form is public and does not verify the email address. A new address is added to DP Email Newsletter as "pending". An address it already holds is left unchanged. DP Events does not send a newsletter confirmation email. Without DP Email Newsletter the tick is saved with the registration only, and shows in the registrations list and CSV export.
- **Only people who tick the newsletter box are added or tagged.** A registrant who does not tick the box is not added to DP Email Newsletter and is not tagged. If an event has a "Newsletter tag", a registrant who ticks the box gets that tag. This holds for confirmed and waitlisted registrations. Moving up from the waitlist does not add or tag anyone.
- **No checkbox questions.** The "checkbox" question type is not offered. A question saved as "checkbox" in an earlier version shows as a text field.
- **Dropdown and radio questions need options.** A dropdown or radio question with no options cannot be answered. Options are typed as one list separated by commas, so an option cannot contain a comma.
- **Times are entered in the site's timezone.** Session times and the close date are typed in the site timezone. Emails and the multi-venue block show session times in the event's own timezone. The Event Registration block shows them in the site timezone.
- **Reminders rely on WordPress scheduled tasks** (WP-Cron), or on Action Scheduler when another plugin provides it.
- **A reminder is not set if its time has already passed.** If an event is saved less than the reminder's number of hours before the first session, no reminder is sent. The reminder counts from the first session only.
- **The reminder email is shorter than the confirmation email.** It lists the session times and has a cancel link. It has no Google or Outlook links, no calendar file note and no venue or join link section.
- **A location's reminder is set when that location is saved.** If a location uses its parent's sessions and the parent's sessions change, save the location again to move its reminder. Changing the default under Events > Settings does not change events that have already been saved.
- **The email to all confirmed attendees is sent in one go**, one message at a time, while the page loads. A large list can time out.
- **The default waitlist email contains only the event title.** It has no session times and no cancel link. Add your own wording in the event's "Waitlist email" box. A person on the waitlist gets a cancel link only if you put `{cancel_link}` in that wording.
- **Emails are sent while the visitor waits.** The confirmation or waitlist email is sent before the form shows its result, so a slow mail server slows the form.
- **The personal data export is short.** It holds the event, name, email and status for each registration. It leaves out the answers to custom questions, the newsletter tick and the dates.
- **The personal data erase tool cancels the registration first.** That can move the next waitlisted person up and email them. It then blanks the name, replaces the email with a made-up address and deletes the answers. The row itself stays. It does not touch any subscriber record in DP Email Newsletter.
- **Lists stop at 100 events.** The Events > Registrations overview and the event pickers in the two registration blocks each show up to 100 events.
- **Deleting the plugin keeps its data.** The database tables, events and settings stay in place.
- **No translations are included.** The `languages/` folder holds only a translation template, and it is older than this version. The messages shown by the form after it loads (for example "Registration is closed." and the spots count) are English only.

## Licence

GPL-2.0-or-later. The `LICENSE` file holds a short licence notice. The full licence text is at <https://www.gnu.org/licenses/gpl-2.0.html>.

Copyright Duelling Pixels, <https://duellingpixels.com>.

Provided as is. Report bugs as GitHub issues at <https://github.com/duellingpixels/dp-events-plugin/issues>.
