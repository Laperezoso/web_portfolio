# Web Portfolio: Image Usage Guide

> Keep it simple and use tokens wisely. A public portfolio can be seen by anyone, so every photo needs a quick check for permission, privacy, and honest labeling before it goes online.

## 1. Which Images Can Be Used

| Image | Okay to use? | What to do |
|---|---|---|
| ECOZONE handover and group photos | Yes, with permission | They show the Chairman, your supervisor, and your groupmates. Ask your supervisor or the MIS Division if publishing is fine, and tell your groupmates |
| ECOZONE fingerprint scanner screen | Yes, after checking | It carries the ECOZONE logo and was made for them. Confirm they are fine with it being public and keep sensitive details out |
| Coding at cubicles photo | Yes | Faces are hidden, but check that no readable code, credentials, or private information shows on the screens |
| Barangay Calarian screenshot | Yes, ideally with permission | It is your own system, but it uses the official barangay seal and building photo. Ask the barangay, or add a note that it is a project built for the barangay |
| Barangay meeting photos | Only with consent | They show officials, residents, and agenda text on the whiteboard. Ask permission, crop to your group and the laptop, or blur other faces |
| Rekord phone mockup | Yes, if labeled honestly | Caption it "Prototype design mockup" or "Concept", not as a finished app. If an AI tool generated it, say so in the caption, or replace it with real screenshots of your prototype when you have them |

## 2. Suggested Project Cards

Show each project as a short card. Lead with a screenshot of the real project, and use people photos only as supporting evidence.

| Project | Image to lead with | Supporting image | Caption idea |
|---|---|---|---|
| ECOZONE Fingerprint Attendance Scanner (OJT) | Scanner screen | Group at the laptop, handover photo | Biometric fingerprint scanner built with my group during OJT at the ECOZONE MIS Division |
| AI-Powered Community Problem Reporting and Management System with GIS-Based Problem Mapping | Barangay Calarian screenshot | Meeting photo (with consent) | Web system where residents report community problems and see them on a map |
| Rekord | Real prototype screenshots when available, otherwise the labeled mockup | None needed | Prototype in development: a one-tap ledger for sales, inventory, and utang tracking |

Each card should include the project title, your role, the tools you used (C++, PHP, Rust, SQL), the image, and a one-line result.

## 3. File Organization

Keep each project's photos inside its own folder, named after the project, so images are easy to find and never mixed up.

```
portfolio/
  images/
    ecozone/
    barangay/
    rekord/
```

| Folder | What goes inside |
|---|---|
| ecozone | Scanner screen, group at the laptop, handover photo, coding photo |
| barangay | Barangay Calarian screenshot, meeting photos (only the ones with consent) |
| rekord | Mockup (labeled as a prototype) and real prototype screenshots |

Name the files clearly inside each folder, in lowercase with hyphens and no spaces, for example `ecozone/fingerprint-scanner-screen.webp`, `barangay/public-services-home.webp`, and `rekord/record-sale-prototype.webp`. In your code, point each project card to its own folder, so adding a new photo means dropping it into the right folder.

## 4. Image Preparation

| Task | How |
|---|---|
| Size | Resize to about 1200 px wide and save as WebP, aiming for under 200 KB each, so the page loads fast |
| Alt text | Write a short description for every image, for example "Group presenting the fingerprint attendance scanner to the ECOZONE chairman" |
| Metadata | Remove location and other metadata from photos on export |
| Cropping | Crop wide photos to focus on the project and your group |
| Privacy check | Look at laptop screens, ID lanyards, papers, and whiteboards for anything private or readable |
| Honest labels | Mark prototypes as prototypes and mockups as mockups |

## 5. Before You Publish

| Check | Done |
|---|---|
| Permission asked for the ECOZONE and barangay photos | |
| Groupmates told that team photos will be public | |
| No private information visible in any image | |
| Rekord is labeled as a prototype | |
| All images are compressed and have alt text | |
| Project names and details match your CV, cover letter, and video resume | |
