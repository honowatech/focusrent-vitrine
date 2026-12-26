<?php

// Preview page of the sample annual rent statement (fictional data).
// Definitions follow docs/RELEVE_ANNUEL.md in the application:
// never describe anything the statement does not do.

return [
    'badge' => 'Sample, fictional data',
    'title' => 'Sample annual rent statement',
    'lead' => 'The statement a landlord gets from Focus Rent for a calendar year: rent expected, money received and what is still owed, month by month, then by unit and by lease. The agency, tenants and amounts are invented; the files were produced by the application itself.',
    'facts' => [
        'agency' => 'Agency',
        'as_at' => 'As at',
        'currency' => 'Amounts in',
    ],
    'downloads' => [
        'title' => 'The two sample files',
        'pdf' => 'Download the PDF',
        'pdf_hint' => 'To print or hand to your accountant',
        'csv' => 'Download the CSV',
        'csv_hint' => 'For Excel or any spreadsheet',
        'note' => 'Sample: fictional data. The CSV is laid out for Excel in French: “;” separator, accents kept, amounts as whole numbers.',
    ],
    'summary' => [
        'attendu' => 'Rent expected',
        'recu' => 'Rent received',
        'impaye' => 'Owed on 31 December',
        'net' => 'Net received',
    ],
    'monthly' => [
        'title' => 'Month by month',
        'month' => 'Month',
        'total' => 'Total :annee',
    ],
    'leases' => [
        'title' => 'By unit and lease',
        'unit' => 'Unit',
        'tenant' => 'Tenant and lease',
        'since' => 'since :date',
        'from_to' => ':debut to :fin',
        'subtotal' => 'Total :local',
    ],
    'columns' => [
        'attendu' => 'Expected',
        'recu' => 'Received',
        'ecart' => 'Difference',
        'impaye' => 'Owed',
        'net' => 'Net received',
    ],
    'scroll' => 'Swipe the table to see every column.',
    'precompte' => 'Withholding tax kept by a business tenant (:montant :devise over the year in this sample) is deducted from the net received.',
    'definitions' => [
        'title' => 'How to read the statement',
        'items' => [
            ['term' => 'Expected', 'text' => 'Lease instalments falling due in the month, at the rent in force on that day. A lease that started during the year only counts from its start; a terminated lease owes nothing after it ends.'],
            ['term' => 'Received', 'text' => 'Money that came in during the month, whichever rent it settles: October rent paid on 4 November counts in November. The advance paid at signing counts in the month of signing, or of moving in if that comes first. Deposits are not included.'],
            ['term' => 'Difference', 'text' => 'Expected minus received for the same month. It is negative when more than the instalment came in: an advance, or a late payment catching up.'],
            ['term' => 'Owed', 'text' => 'What is still due on the period’s instalments at the closing date. A late payment widens the difference for its month, but is no longer owed once paid.'],
            ['term' => 'Net received', 'text' => 'Received, minus withholding tax kept by a business tenant, plus VAT and late fees if any.'],
        ],
        'limit' => 'Expenses, charges and taxes are not included: this is a statement of your rents, not a tax return. It gives you the figures to copy onto yours.',
    ],
    'app' => [
        'title' => 'In Focus Rent',
        'text' => 'Finances menu › Annual statement: pick the year, read the statement on screen, then export it as PDF or CSV. It is calculated from the payments you record during the year.',
    ],
    'cta' => [
        'title' => 'Your own figures, ready in January',
        'text' => 'Record your payments in Focus Rent during the year: the statement builds itself.',
        'button' => 'Try Focus Rent for free',
        'article' => 'Read our guide to rental income tax (in French)',
    ],
];
