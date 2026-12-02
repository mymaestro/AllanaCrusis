# Tablet navigation and home-page discussion

## Context

- Work is on branch `feature/tablet-navigation-ux`.
- No home-page implementation changes have been made yet.
- `/home` (`src/home.php`) is the app's practical home; `/` is a rarely used landing page.
- The current home page's charts and numbers are interesting, but not especially useful in daily work. A separate Library Statistics page was discussed as a possible home for them; `/reports` serves a different, data-quality purpose.

## UX direction discussed

- Make `/home` a practical, task-oriented launchpad for different users, not just the librarian.
- Group entry points by workflows, such as maintaining the library, preparing/distributing music, and managing performances.
- Managing performances can include planning programs, concert details, marketing/concert programs, and recordings.
- Workflows may link to the same pages; that is acceptable when the task framing differs.
- Consider medium-sized, touch-friendly cards with one clear link each, grouped under workflow headings.
- Surface timely work related to upcoming performances where useful, without assuming a fixed season.
- It is undecided whether shortcuts should be curated or dynamically ranked using usage tracking.

## Next session

Continue the discussion or start a focused `/home` redesign on the feature branch. Before implementation, agree on the workflow groups, card destinations, and whether to move the existing charts to a separate Statistics page.

## Idea

Here’s a possible shape for /home—task-based, with timely work surfaced first and familiar pages allowed to appear in more than one workflow:

HOME
├── Up next (when relevant)
│   └── Upcoming performance / program
│       ├── Review the program
│       ├── Prepare or distribute parts
│       └── Create concert materials
│
├── Maintain the library
│   ├── Find or update compositions
│   ├── Manage parts and instrumentation
│   └── Review data issues
│
├── Prepare and distribute music
│   ├── Check parts and PDFs
│   ├── Build a section distribution
│   └── Manage download links
│
├── Manage performances
│   ├── Plan a program
│   ├── Manage concert details
│   ├── Create marketing and concert programs
│   └── Manage recordings
│
└── Supporting tools (based on permissions)
    ├── Supporting data
    ├── Users and settings
    └── Library statistics