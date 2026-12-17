# Design Guidelines: Miami Dance Fundraiser

**For:** everyone who designs or builds the public site and admin panel
**Read with:** [01-PROJECT-PLAN.md](01-PROJECT-PLAN.md)

## 1. Who we design for

Most users are not comfortable with technology, and some do not read easily. Many will be standing at a loud festival, using one hand, on a phone, in bright sun.

### Eight rules

1. **Phone first, always.** Every page must work fully on a phone (section 6).
2. **One main action per screen.** A person should know what to press within three seconds.
3. **Use everyday words.** Short sentences. No technical terms.
4. **Make it big.** Large text, large buttons, large photos.
5. **Never use an icon alone.** Every icon has a word beside it.
6. **Never use color alone.** A status always has a word too.
7. **Always say what happened and what comes next.**
8. **Ask for less.** If we do not need a field, remove it.

## 2. Brand

CCCL's branding comes first. The design takes its look from the logo: **bright overlapping squares, white space and joyful children.** The mood is hopeful and festive, never sad.

| Logo | Where | Size |
|---|---|---|
| CCCL USA | Header and scoreboard | Largest |
| Our Lady of Lebanon | Event section and footer | Medium |
| Blinders Vision Foundation | Footer, and the payment box as "Donations are powered by Blinders Vision Foundation" | Small |

Logo rules:

- Use the **light background** file on white and the **dark background** file on navy.
- Keep empty space around the logo equal to one quarter of its height.
- Do not recolor, stretch, crop, add a shadow, or place it on a photo.
- Crop the wide empty margin out of the supplied PDFs when exporting to SVG.

## 3. Colors

The brand colors were measured from the supplied logo PDFs. The PDFs use print colors (CMYK), so screens can show them slightly differently. If CCCL has official web color codes, use those and check contrast again.

### Brand colors

| Name | Code | Print (CMYK) | Use |
|---|---|---|---|
| Navy | `#1D1B40` | 100 100 30 30 | Headings, main text, dark areas, normal buttons |
| Teal | `#4AB8B2` | 66 0 29 0 | Decoration, progress bars |
| Yellow | `#F1B12A` | 1 30 99 0 | **Main public action only:** Donate and Register now. Also small number squares and event cards |
| Orange | `#E8813C` | 0 56 90 0 | Decoration |
| Light green | `#84BD45` | 50 1 98 0 | Decoration |
| Green | `#36AA4D` | 75 0 96 0 | Decoration |

### Working colors

| Name | Code | Use |
|---|---|---|
| Dark teal | `#0B7A7A` | Links, selected items, small teal text |
| Pale teal | `#E8F6F5` | Selected background, soft sections |
| Text gray | `#4A4A5E` | Secondary text |
| Field border | `#7C8196` | Input borders |
| Line | `#E1E4EC` | Thin dividing lines, neutral labels |
| Page background | `#F7F8FB` | Admin background, alternate sections |
| White | `#FFFFFF` | Cards, public background |

### Status colors

| Meaning | Text | Background | Always show the word |
|---|---|---|---|
| Good | `#1E7B34` | `#EAF6EC` | Live, Paid |
| Waiting | `#7A4B00` | `#FFF4D6` | Waiting |
| Problem | `#B3261E` | `#FDECEA` | Declined, Not paid |
| Neutral | `#4A4A5E` | `#E1E4EC` | Hidden, Refunded |

### Contrast

Normal text needs at least 4.5 : 1. These pairs were calculated:

| Pair | Contrast | Result |
|---|---:|---|
| Navy on white | 16.4 | Good |
| Navy on yellow (Donate button) | 8.6 | Good |
| Navy on teal | 6.9 | Good |
| Text gray on white | 8.6 | Good |
| Dark teal on white | 5.2 | Good |
| Green on pale green | 4.8 | Good |
| Red on pale red | 5.7 | Good |
| **White on teal** | 2.4 | **Do not use** |
| **White on orange** | 2.8 | **Do not use** |

**Simple rule: on a bright logo color, text is always navy.**

### Balance

About 70% white, 20% navy and 10% bright colors. Use the bright squares in the hero, behind section titles and on the scoreboard. Never put them behind text people must read.

## 4. Text

| Font | Use |
|---|---|
| **Atkinson Hyperlegible** | Everything. It was designed to be easy to read. |
| **Inter** (numbers and $ only) | All numbers. Atkinson Hyperlegible draws a line through 0, which can make $50 hard to read. |
| **Playfair Display** | Public pages: headings, big numbers, and the moving words of the second landing page. Its style is close to the logo lettering. Never for small text, forms or buttons, because its thin lines are hard to read when small. Not used in the admin panel |

All are free. Host the files on our own server.

| Style | Phone | Desktop | Weight |
|---|---:|---:|---|
| Campaign title | 34 px | 56 px | 700 |
| Page title | 28 px | 36 px | 700 |
| Section title | 24 px | 28 px | 700 |
| Dancer name on card | 20 px | 22 px | 700 |
| Body | 18 px | 18 px | 400 |
| Button | 20 px | 20 px | 700 |
| Help text and labels | 16 px | 16 px | 400 or 700 |

- **16 px is the smallest text allowed**, including in admin tables.
- Line height is 1.5 for body text and 1.2 for titles.
- Keep lines under about 65 characters. Align text left.
- Do not use all capitals, italics or thin weights.

## 5. Words

Write for a 5th or 6th grade reading level. Keep sentences under 15 words. Use the same word for the same thing everywhere: **dancer**, **donate**, **votes**.

| Do not write | Write |
|---|---|
| Participant, contestant, performer | Dancer |
| Submit | Send my registration |
| Proceed to checkout | Donate $50 |
| Transaction successful | Thank you! Your donation worked. |
| Authentication failed | That email or password is not right. Try again. |
| Pending approval | Waiting |
| Reject | Decline |
| Deactivate user | Turn off this admin |
| Export CSV | Download list (opens in Excel) |
| Invalid input | Please type your email, like name@example.com |
| 01/31/27 | Sunday, January 31, 2027 |

Errors say **what happened** and **what to do**. Never blame the person or show a code alone.

Avoid pressure such as "Hurry!" or "Children will die without you." Show hope and facts.

### Approved campaign text

- **Tagline:** Show up. Give back.
- **Story:** use the client's narrative from item 7 of the requirement.
- **About CCCL** (from its 2026 presentation): "CCCL opened in Beirut in 2002. It gives free cancer treatment to children. More than 5,900 patients have been treated so far. It depends on donations."

Two warnings about that presentation: it mentions matched gifts and tax deductions. **Do not mention matched gifts.** For tax, show only the client's approved wording from the tax text setting. Do not write "tax-deductible" ourselves.

## 6. Mobile first and layout

**Strict rule: every page, public and admin, must work fully on a phone. A page that fails on a phone is not finished.** Most people will use this site on a phone, so design, build and review the phone version first. Desktop comes second.

### Mobile rules for every page

- Design at **360 px** wide. Also check 320, 390, 430, 768, 1024 and 1440 px.
- The page never scrolls sideways.
- Every feature on desktop is also on the phone. Do not hide anything because the screen is small.
- Nothing depends on hover. Everything works by tapping.
- Every swipe also has a button that does the same thing.
- Put the main button in the lower part of the screen, where the thumb reaches.
- Touch targets are at least 48 × 48 px, with at least 8 px between them.
- Open the right keyboard: number pad for amounts, email keyboard for email.
- The keyboard must never cover the field being typed in or its error.
- Keep fixed bars clear of the iPhone notch and home bar (`env(safe-area-inset-*)`).
- Use `100dvh` for full-height screens, because `100vh` is wrong in some phone browsers.
- Never block zoom.
- Tables become cards below 768 px.
- Check phones held sideways too. Fixed bars must leave room for the content.

The scoreboard is made for a large screen, but it also needs a phone version: a simple ranked list.

### Mobile app look (public pages)

The public site should feel like an app on the phone, but it opens in the browser with nothing to install.

| Part | Design |
|---|---|
| **Top bar** | 56 px high, white, stays at the top. CCCL logo on Home; a back arrow with the word "Back" and the page title on other pages. |
| **Bottom tabs** | 64 px high, stays at the bottom. Four tabs, each with an icon and a word: **Home, Dancers, Scores, Join**. The open tab has a pale teal shape behind it and bold text. |
| **Donate bar** | On a dancer's page, this replaces the bottom tabs, so there is only one bar. It holds one large yellow button. |
| **Bottom sheet** | A panel that slides up from the bottom for the payment step, sharing and filters. It has a title and a "Close" button. |
| **Cards** | Large photos, 16 px corners, soft shadow, full-card tap. |
| **Loading** | Gray shapes in the place of the content, not a blank page or a lone spinner. |
| **Page change** | A quick, smooth fade or slide, so it does not feel like a page reload. |

"Dancers" opens the dancer list on the landing page. "Join" opens the registration page.

Also set the browser bar color to navy and add a home-screen icon. Do not show an "Install our app" message.

**On desktop (1024 px and wider):** the bottom tabs become links in the top bar, the bottom sheet becomes a centered box, and the dancer page has two columns: photo on the left and donate box on the right. Do not show a phone-shaped frame on a large screen.

**Admin pages** follow the same mobile rules, with a plain look and very little animation.

### Sizes

- Use spacing steps of 4, 8, 16, 24, 32, 48 and 64 px.
- Page margin is 16 px on phones and 32 px on desktop. The widest content is 1120 px; forms are 560 px.
- Corners are 16 px on cards, 24 px on the top of bottom sheets, and 12 px on buttons and fields.
- Use one soft shadow on cards: `0 2px 8px rgba(29, 27, 64, 0.10)`.

| Dancer cards | Under 400 px | 400 to 767 px | 768 to 1023 px | 1024 px and wider |
|---|---:|---:|---:|---:|
| Columns | 1 | 2 | 3 | 4 |

## 7. Components

### Buttons

| Type | Look | Use |
|---|---|---|
| **Donate** | Yellow, navy text, 60 px high | The main public action: Donate, or Register now. Never two different yellow buttons on one screen |
| **Main** | Navy, white text, 52 px high | Save, Approve, Send |
| **Second** | White, navy border and text, 52 px high | Cancel, Back, Share |
| **Danger** | White, red border and text, 52 px high | Decline, Hide, Turn off |

- On phones, main buttons are full width.
- Leave at least 12 px between buttons.
- After a press, show "Please wait…" and block a second press.
- Do not show a gray, disabled button with no reason. Let people press it, then explain what is missing.
- Keyboard focus shows a 3 px navy outline with a white gap.

### Amount buttons

- Six large buttons, two per row: $10, $20, $50, $100, $500, $1,000.
- Each shows the dollars and votes: **$50**, then "50 votes".
- A selected button has a dark teal border, pale teal background and a check mark.
- "Other amount" sits below at full width and opens the number keypad.
- Nothing is selected at first. The visitor makes the choice.

### Form fields

- The label is always above the field. Do not use placeholder text as the label.
- Fields are at least 52 px high with 18 px text.
- Show one column only. Mark optional fields "(optional)".
- Show errors in red with a word, under the field, after the person leaves it. Keep everything they typed.
- The photo button says "Choose a photo", then opens a box where the person moves and zooms the photo inside a square. "Use this photo" shows the picture, with "Change photo" and "Move or zoom".

### Dancer card

- Square photo, number badge, name, votes, and a **Donate** button.
- The whole card opens the dancer's page.
- Teams show a "Team" label.
- If there is no photo, or it fails to load, show the dancer's first letter on a logo color, over a soft shape of a dancer (three dancers for a team).

### Messages

- Good and error messages stay on the page until closed. They do not disappear on their own.
- Ask "Are you sure?" only for decline, hide, turn off, and closing donations.
- The box opens with **No, go back** selected, so pressing Enter by mistake does nothing.
- The question names the action: "Hide Maya Haddad? People will not see this page." Buttons say **Yes, hide** and **No, go back**.

## 8. Public screens

### Landing page

```
┌──────────────────────────────┐
│ [CCCL logo]                  │
├──────────────────────────────┤
│  ▪▪ bright logo squares ▪▪   │
│  Dance for the children      │  working title; client to approve
│  Show up. Give back.         │
│  Sunday, January 31, 2027    │
│  Our Lady of Lebanon, Miami  │
│  ┌──────────────────────────┐│
│  │     PICK A DANCER        ││  yellow, jumps to list
│  └──────────────────────────┘│
│  I want to dance → Register  │
├──────────────────────────────┤
│        $12,450 raised        │
│        by 24 dancers         │
├──────────────────────────────┤
│  How it works                │
│  1 Pick a dancer             │
│  2 Choose an amount          │
│  3 Pay. Every $1 is 1 vote.  │
├──────────────────────────────┤
│  Dancers                     │
│  [ Find by name or number  ] │
│  ┌───────────┐ ┌───────────┐ │
│  │   photo   │ │   photo   │ │
│  │ No. 12    │ │ No. 7     │ │
│  │ Maya H.   │ │ Cedar Team│ │
│  │ 1,240     │ │ 980 votes │ │
│  │ [Donate]  │ │ [Donate]  │ │
│  └───────────┘ └───────────┘ │
├──────────────────────────────┤
│  Where your money goes       │
│  About CCCL                  │
├──────────────────────────────┤
│  Church and Blinders logos   │
│  Contact · Privacy · Legal   │
│  [ Stop motion ]             │
╞══════════════════════════════╡
│  Home  Dancers  Scores  Join │  bottom tabs, always visible
└──────────────────────────────┘
```

Sort the list by number so every dancer has a fair place. The scoreboard is the place for ranking.

### Dancer page

```
┌──────────────────────────────┐
│ ← Back                       │
│ ┌──────────────────────────┐ │
│ │       large photo        │ │
│ └──────────────────────────┘ │
│ No. 12                       │
│ Maya Haddad                  │
│ 1,240 votes · $1,240 raised  │
│ Short bio…                   │
├──────────────────────────────┤
│ Choose an amount             │
│ Every $1 is 1 vote           │
│ ┌────────────┐┌────────────┐ │
│ │ $10        ││ $20        │ │
│ │ 10 votes   ││ 20 votes   │ │
│ └────────────┘└────────────┘ │
│ ┌────────────┐┌────────────┐ │
│ │ ✓ $50      ││ $100       │ │
│ │ 50 votes   ││ 100 votes  │ │
│ └────────────┘└────────────┘ │
│ ┌────────────┐┌────────────┐ │
│ │ $500       ││ $1,000     │ │
│ └────────────┘└────────────┘ │
│ [ Other amount  $          ] │
├──────────────────────────────┤
│ Share Maya's page            │
│ [Text] [WhatsApp]            │
│ [Facebook] [Copy link]       │
╞══════════════════════════════╡
│ [       Donate $50        ]  │  donate bar, always visible
└──────────────────────────────┘
```

Before an amount is chosen, the bar says **"Choose an amount"** and moves the page to the amounts. After that it says **"Donate $50"** and opens the payment sheet:

```
┌──────────────────────────────┐
│ Check your donation    Close │
│                              │
│ You are giving $50           │
│ to Maya Haddad (No. 12).     │
│ Maya gets 50 votes.          │
│ [   PayPal's own buttons  ]  │
│ 🔒 PayPal handles your       │
│    payment safely.           │
│ Donations are powered by     │
│ Blinders Vision Foundation.  │
└──────────────────────────────┘
```

PayPal decides which payment choices appear, and supplies their names and colors. Do not write "pay by card" in our own text, because that choice may not appear for everyone. Load the PayPal buttons after the sheet has finished opening, and do not animate the sheet while they are showing.

**When voting is turned off,** remove every mention of votes: amount buttons show dollars only, the summary says "You are giving $50 to Maya Haddad (No. 12).", cards and the scoreboard show money raised, and "How it works" step 3 says "Pay safely with PayPal." Design and check both versions of each page.

Never type vote numbers into a page. They always come from the vote rule, because the $1 = 1 vote price may change.

### Thank-you page

```
┌──────────────────────────────┐
│           ✓ (green)          │
│         Thank you!           │
│   Your donation worked.      │
│                              │
│   You gave       $50         │
│   Dancer         Maya Haddad │
│   Votes added    50          │
│   PayPal number  8AB12345CD  │
│                              │
│   You are helping children   │
│   with cancer get care.      │
│                              │
│ [    Donate again        ]   │
│ [    Share Maya's page   ]   │
│   See all dancers            │
└──────────────────────────────┘
```

If PayPal is still checking: "We are waiting for PayPal. You do not need to pay again. The votes will show when PayPal says yes." **Do not show a green check** in this case.

### Registration page

One short page in this order:

1. **Who is dancing?** Two large choices: "Just me" or "A team"
2. Name, or team name and captain's name
3. Email
4. About you, or names of team members (300 characters at most)
5. Photo
6. "Is any dancer under 18?" If yes, ask for the parent or guardian's name
7. Consent box: "You may show this name, photo and story on the website." For a child, the parent or guardian agrees.
8. **Send my registration**

Then show: "We got it! Your dancer number is 25. We will check your registration and email you."

### Scoreboard

- Made for a 1920 × 1080 screen that people read from far away.
- Navy background, white text and bright logo-color bars.
- Top: total raised in very large numbers (about 120 px).
- Middle: top 10 dancers with place, photo, number, name, votes and bar.
- If there are more than 10 dancers, change pages every 10 seconds.
- Side: QR code at least 300 px wide, on white, with "Scan to donate".
- When a total changes, move the bar gently for under one second. No flashing.
- On a phone, show a simple ranked list with the normal bottom tabs and no QR code.
- If the internet drops, keep the last totals and show "Last update 7:42 pm".

## 9. Admin screens

### Layout

- Desktop: a left menu with icons and words. Phone: a "Menu" button that opens the same list.
- Menu: **Home, Dancers, Donations, QR code**. Super admins also see **Admins, Settings, Activity**.
- Do not show links that the person cannot use.
- The top right shows the person's name and "Log out".

### Home

```
┌────────────┬──────────────────────────────────────┐
│ CCCL logo  │ Hello, Rana                  Log out │
│            │                                      │
│ Home       │ ┌──────────────────────────────────┐ │
│ Dancers    │ │ 3 dancers are waiting for you    │ │
│ Donations  │ │ [ Check them now ]               │ │
│ QR code    │ └──────────────────────────────────┘ │
│            │ ┌──────────┐┌──────────┐┌──────────┐ │
│ Admins *   │ │ $12,450  ││ 186      ││ 24       │ │
│ Settings * │ │ raised   ││ donations││ dancers  │ │
│ Activity * │ └──────────┘└──────────┘└──────────┘ │
│            │ [ + Add a dancer ]                   │
│ * super    │ Latest donations                     │
│   admin    │ $50 to Maya Haddad · 2 minutes ago   │
└────────────┴──────────────────────────────────────┘
```

### Check a dancer

Show the dancer exactly as visitors will see them: large photo, name, number and bio. Below are only two large buttons: **Approve** and **Decline**. After a choice, open the next waiting dancer.

### Lists

- Show 5 columns at most. On phones, each row becomes a card.
- Put one large search box above the list.
- Filters are clear buttons: All, Waiting, Live, Hidden.
- Row buttons use words, such as "Edit". Do not use a three-dot menu.
- An empty list says what to do: "No dancers yet. Add your first dancer."

### Settings

- Group settings by plain questions: "Can people donate now?" with **Yes** and **No**.
- Show a preview before saving text.

## 10. Photos and pictures

- **Dancers:** happy, clear faces. Crop to a square, with the face near the center.
- **CCCL children:** use only photos that CCCL has approved. Never use a patient photo from the web.
- Save photos as WebP at 400 px and 1000 px. Cards load the small one, under 60 KB.
- Use one simple outline icon set (Lucide), 24 px, navy.
- Every photo has a text description, for example "Photo of Maya Haddad".

## 11. Easy for everyone (accessibility)

The target is **WCAG 2.2 level AA**.

- Everything works by keyboard.
- Every field has a real label that a screen reader can read.
- Touch targets are at least 48 × 48 px.
- The page still works with text at 200%.
- Motion stops if the person's device asks for less motion, or if they press "Stop motion" (section 13).
- Total updates are not read aloud every time they change.

## 12. Speed

- The landing page shows its main content within 2.5 seconds on a normal mobile connection.
- Landing page download before scrolling: under 500 KB.
- Photos lower on the page load only when needed.
- Load PayPal's script only on the dancer page.

## 13. Animation

Animation should make the site feel alive and festive, like a dance event. It must also help people: show that a tap worked, that something changed, or where to look next.

### Touch and screen animations

| Where | What happens | Time |
|---|---|---:|
| Any button or card | Shrinks slightly (to 97%) while pressed, then springs back | 120 ms |
| Amount button | Pops gently, the check mark draws itself, and the border turns teal | 200 ms |
| "Maya gets 50 votes" | The number rolls up or down to the new amount | 300 ms |
| Bottom tab | The pale teal shape slides to the tapped tab and the icon gives a small bounce | 200 ms |
| Bottom sheet | Slides up while the page behind darkens | 280 ms |
| Dancer cards | Fade and rise 16 px, one after another, the first time they come into view | 300 ms |
| Event cards | Open upward one after another, the icon springs in, the words slide up. Then a soft light visits each card, or follows the mouse. See-through tilted squares and a dotted outline sit in the corner, away from the words, and turn a little under the mouse. Not used for other cards, so it stays special | 900 ms, light 10 s |
| First words of the second look (`/look-2`) | Rings of soft dots and small squares turn slowly behind the words. They fade near text, and move away from the mouse | Always, slow |
| Dancer photo | Grows from the card into the large photo on the next page, where the browser supports it | 300 ms |
| Total raised | Counts up once when the page opens, then rolls to each new total | 800 ms |
| New votes | The number bumps and a small "+50" floats up beside it | 600 ms |
| Form error | The message slides open. The field does not shake. | 200 ms |
| Thank-you page | The check mark draws itself, then logo-color squares burst like confetti, **once** | 1.5 s |
| Scoreboard place change | Rows slide smoothly to their new places | 800 ms |

Confetti plays only for a payment that PayPal has confirmed. It never plays while a payment is waiting or after one fails.

### Background animation: "dancing squares"

Soft teal, orange, yellow and green squares, taken from the logo style, drift, turn and overlap slowly like dancers on a floor.

| Page | Background |
|---|---|
| Landing, top section | 6 to 8 squares moving slowly, each loop 20 to 40 seconds. They move a little with scrolling. |
| Dancer page | 3 or 4 squares around the edge of the photo, slow |
| Thank you | Gentle drift after the confetti |
| Scoreboard | Slow drift on navy, dimmer than the bars |
| Registration | Still squares at the top only |
| Payment step, privacy, terms and all admin pages | **No background animation** |

- Keep squares at the edges. Text sits on a solid white or navy area, never directly on moving shapes.
- Use plain squares only. **Never animate, split or change the real CCCL logo** or the child figures in it.

### Rules

- **One thing grabs attention at a time.** The background is always the quietest part.
- Animation never delays a person. Buttons work at once, even while something is moving.
- Nothing moves while a person is paying, except a "Please wait…" sign.
- No flashing, shaking, spinning text, automatic sliders or sound.
- **Respect the phone's "reduce motion" setting.** Show the final state at once, with still squares and no confetti.
- **Show a "Stop motion" button** on pages with a moving background, and remember the choice. Accessibility rules require a way to stop movement that lasts more than 5 seconds.
- If JavaScript or an animation fails, all content must still be visible.

### How to build it

- Use CSS first, then Alpine.js and the browser's own animation tools. Do not add a large animation library. All animation code together stays under 15 KB.
- Animate only `transform` and `opacity`. Do not animate size, position, shadow or blur.
- Pause the background when it is off screen or the browser tab is hidden.
- Use no background video or large GIF, because they use too much mobile data.
- Aim for 60 frames per second on a low-cost Android phone. If it stutters, use fewer squares or make them still.

## 14. Tailwind colors and fonts

Place this in `resources/css/app.css` (Tailwind 4):

```css
@theme {
  --color-navy: #1D1B40;
  --color-teal: #4AB8B2;
  --color-teal-dark: #0B7A7A;
  --color-teal-pale: #E8F6F5;
  --color-yellow: #F1B12A;
  --color-orange: #E8813C;
  --color-lime: #84BD45;
  --color-green: #36AA4D;

  --color-text-soft: #4A4A5E;
  --color-field: #7C8196;
  --color-line: #E1E4EC;
  --color-page: #F7F8FB;

  --color-good: #1E7B34;
  --color-good-pale: #EAF6EC;
  --color-wait: #7A4B00;
  --color-wait-pale: #FFF4D6;
  --color-bad: #B3261E;
  --color-bad-pale: #FDECEA;

  --font-sans: "Plain Numbers", "Atkinson Hyperlegible", Arial, sans-serif;
  --font-title: "Playfair Display", Georgia, serif;

  --radius-card: 16px;
  --radius-sheet: 24px;
  --radius-control: 12px;
  --shadow-card: 0 2px 8px rgba(29, 27, 64, 0.10);

  --ease-out-soft: cubic-bezier(0.22, 1, 0.36, 1);
  --ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1);
}
```

Build these Blade components once and reuse them: `button`, `field`, `photo-field`, `amount-picker`, `dancer-card`, `status-label`, `message`, `confirm-box`, `stat-box`, `empty-list`, `top-bar`, `bottom-tabs`, `donate-bar`, `bottom-sheet`, `loading-card`, `dancing-squares`, `confetti`, `stop-motion`.

## 15. Checklist for every screen

- [ ] Can a new person say what this screen is for in three seconds?
- [ ] Is there only one main button?
- [ ] Are all words simple and the same as in section 5?
- [ ] Is all text 16 px or larger?
- [ ] Does every icon and status have a word?
- [ ] Is text on bright colors navy?
- [ ] Was it checked on a real iPhone and a real Android phone?
- [ ] Does it work at 360 px wide with one thumb, and at every size in section 6?
- [ ] Is there no sideways scrolling, and nothing hidden behind a fixed bar or the keyboard?
- [ ] Do public pages feel like an app: top bar, bottom tabs or donate bar, smooth changes?
- [ ] Does each animation follow section 13, and does the page work with motion turned off?
- [ ] Are the empty, loading, error and success versions designed?
- [ ] Does each error say how to fix the problem?
- [ ] Does it work with a keyboard and 200% text?
