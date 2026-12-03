=== DP Events ===
Contributors: duellingpixels
Tags: events, registration, calendar, ics, waitlist
Requires at least: 6.5
Tested up to: 7.0
Requires PHP: 8.2
Stable tag: 1.4.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Event registration with blocks, multi-session and multi-venue events, capacity and waitlist, and confirmation emails with a calendar file.

== Description ==

DP Events lets you create events in the WordPress admin, place a registration form on any page with a block, and manage the people who register. Registrants get a confirmation email with a calendar file.

**Events**

* An "Events" section in the admin. Each event has a title, featured image, description, one or more sessions, a capacity, and an on/off switch for registration.
* Optional registration close date. After it passes, new registrations are refused and the form shows as closed.
* Multi-venue events: one parent event with a location event for each venue or online location. Each location has its own capacity, timezone and registrations, and uses the parent's sessions unless it has its own.
* Custom questions on each event's form: text, long text, dropdown or radio buttons, each optionally required.

**Blocks**

* Event Registration: a registration form for one event, with display options, a button style, and an optional redirect page after a successful registration.
* Multi-Venue Event Registration: the visitor picks a location, then registers for it. A link with `?location=` and the location's slug selects that location in advance.
* Events List: cards for upcoming events, past events or both, in one to four columns. A multi-venue event shows as one card. If an event has a "Promotional / landing page URL", its card links there. Links to other websites open in a new tab.

**Registration**

* One registration per email address per event.
* Capacity per event (0 means unlimited), with a waitlist that can be switched off per event.
* A cancel link in every confirmation email. The link opens a page with a "Cancel my registration" button, and the registration is cancelled only when that button is pressed. When a confirmed person cancels, the person who has waited longest is moved up and emailed.
* A honeypot field, and a limit of five attempts per IP address per event every ten minutes. An attempt is counted only after the other checks have passed (see Limits).

**Emails**

* Confirmation email with a calendar file (.ics, one entry per session), Google and Outlook calendar links, the venue or join link, and a cancel link.
* Waitlist email, and an email when someone is moved off the waitlist.
* Optional reminder email to confirmed registrants a set number of hours before the first session.
* Per-event wording for each email, with the placeholders `{first_name}`, `{event_title}` and `{cancel_link}`.

**Managing registrations**

* Events > Registrations: counts for every event, and for one event a list you can filter, search and export to CSV. A parent event's CSV covers all of its locations, with a column for each location's custom questions. Cells that start with `=`, `+`, `-` or `@` are exported with a leading single quote so a spreadsheet does not run them as formulas.
* Resend an email, cancel a registration, or email all confirmed attendees.
* Events with confirmed or waitlisted registrations cannot be binned or deleted.
* Registrations are included in the WordPress personal data export and erase tools. The export holds the event, name, email and status only (see Limits).
* Administrators, Editors and Shop Managers can manage events and registrations. Only users who can manage site options can open Events > Settings.

**Optional companion plugin: DP Email Newsletter**

DP Events works on its own. If the separate DP Email Newsletter plugin is active on the same site (it is not included), DP Events also wraps its emails in that plugin's email header and footer, can show a Cloudflare Turnstile check using the keys saved in that plugin, can add a registrant who ticks the newsletter box to that plugin's list as a "pending" subscriber, and can give that registrant a tag set per event or location (needs DP Email Newsletter 2.8.6 or later).

**Limits**

* Without DP Email Newsletter there is no Turnstile check. The only spam protection is the honeypot field and the limit of five attempts per IP address per event every ten minutes.
* Without DP Email Newsletter an admin notice says so. Each user can dismiss it. Emails are sent with the standard WordPress mail function. The notice says newsletter opt-in "is disabled". The form still shows the "Subscribe to our newsletter" tick box, and the tick is still saved with the registration.
* The attempt limit counts only requests that pass the other checks. A request that fails the honeypot, the Turnstile check, the closed check, the email or name check or a custom question check does not use up one of the five attempts. The limit goes by the address the server sees. Behind a proxy or CDN that may be the proxy's address, shared by many visitors.
* The form needs JavaScript. With JavaScript off in the visitor's browser, the registration form does not work.
* Events are public pages. Each event has its own address, `/events/` followed by the event's slug. The plugin has no page layout of its own for that address, so what a visitor sees there depends on the theme. An Events List card links to that address unless the event has a "Promotional / landing page URL".
* Do not pick a multi-venue parent in the Event Registration block. The block's event picker lists every published event, including multi-venue parents and their locations. If a parent is picked, a visitor who submits the form is told "Please choose a location to register for."
* Raising capacity does not move anyone off the waitlist. A waitlisted person is moved up only when a confirmed person cancels. After a capacity increase, the next new registrant takes the free place ahead of the people already waiting.
* The newsletter tick box does not create an active subscriber. A new address is added to DP Email Newsletter as "pending" and an address it already holds is left unchanged. DP Events does not send a newsletter confirmation email. Without DP Email Newsletter the tick is saved with the registration only, and shows in the registrations list and CSV export.
* Only people who tick the newsletter box are added or tagged. A registrant who does not tick the box is not added to DP Email Newsletter and is not tagged. If an event has a "Newsletter tag", a registrant who ticks the box gets that tag. This holds for confirmed and waitlisted registrations. Moving up from the waitlist does not add or tag anyone.
* The "checkbox" question type is not offered. A question saved as "checkbox" in an earlier version shows as a text field.
* A dropdown or radio question with no options cannot be answered. Options are typed as one list separated by commas, so an option cannot contain a comma.
* Session times and the close date are typed in the site timezone. Emails and the multi-venue block show session times in the event's own timezone. The Event Registration block shows them in the site timezone.
* Reminders rely on WordPress scheduled tasks (WP-Cron), or on Action Scheduler when another plugin provides it.
* A reminder is not set if its time has already passed. If an event is saved less than the reminder's number of hours before the first session, no reminder is sent. The reminder counts from the first session only.
* The reminder email lists the session times and has a cancel link. It has no Google or Outlook links, no calendar file note and no venue or join link section.
* A location's reminder is set when that location is saved. If a location uses its parent's sessions and the parent's sessions change, save the location again to move its reminder. Changing the default reminder under Events > Settings does not change events that have already been saved.
* The email to all confirmed attendees is sent in one go while the page loads. A large list can time out.
* The default waitlist email contains only the event title. It has no session times and no cancel link. Add your own wording in the event's "Waitlist email" box. A person on the waitlist gets a cancel link only if you put `{cancel_link}` in that wording.
* Emails are sent while the visitor waits. The confirmation or waitlist email is sent before the form shows its result, so a slow mail server slows the form.
* The personal data export holds the event, name, email and status for each registration. It leaves out the answers to custom questions, the newsletter tick and the dates.
* The personal data erase tool cancels the registration first. That can move the next waitlisted person up and email them. It then blanks the name, replaces the email with a made-up address and deletes the answers. The row itself stays. It does not touch any subscriber record in DP Email Newsletter.
* The Events > Registrations overview and the event pickers in the two registration blocks each show up to 100 events.
* Deleting the plugin keeps its database tables, events and settings.
* No translations are included. The `languages/` folder holds only a translation template, and it is older than this version. The messages shown by the form after it loads are English only.

Provided as is. Report bugs as GitHub issues at https://github.com/duellingpixels/dp-events-plugin/issues

== Installation ==

1. Put the `dp-events` folder in `/wp-content/plugins/`, or upload a zip of it under Plugins > Add New Plugin > Upload Plugin.
2. Activate DP Events on the Plugins screen.
3. Create an event under Events, add at least one session, tick "Registration open" and publish.
4. Add the Event Registration block (or the Multi-Venue Event Registration block) to a page and pick the event.

The block files in `build/` are included, so there is no build step.

== Frequently Asked Questions ==

= Does it need DP Email Newsletter? =

No. DP Events records registrations and sends its emails on its own. See "Limits" for what is missing without it.

= What happens to my data if I delete the plugin? =

Nothing is removed. The database tables, events and settings stay in place.

== Changelog ==

= 1.4.2 =
* First public release.
* The newsletter tick box on the registration form no longer makes an address an active subscriber. New addresses are added as "pending" and existing subscribers are left unchanged.
* An event's "Newsletter tag" is now given only to registrants who tick the newsletter box. A registrant who does not tick the box is not added to DP Email Newsletter and is not tagged.
* Added the "Registration closes" field to events. The close date was checked before but could not be set.
* The default reminder under Events > Settings now prefills the reminder field of new events.
* The cancel link now opens a confirmation page. The registration is cancelled only when the button on that page is pressed.
* CSV export: cells that could be read as spreadsheet formulas get a leading single quote, and a parent event's export now includes each location's custom question answers.
* Radio questions now show as radio buttons. The "checkbox" question type is no longer offered.
* The "DP Email Newsletter is not active" admin notice can be dismissed per user.
* The compiled block files in `build/` are now part of the repository.
* Minimum WordPress version raised to 6.5, which the blocks need for their front-end styles.
