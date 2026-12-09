<?php

return [
    'hero' => [
        'eyebrow' => 'FocusRent · Rental management software in Douala',
        'title' => 'On the 5th of the month, do you know how much rent is still due?',
        'lead' => 'One tenant tells you they paid 50,000 FCFA. Another asks whether the room is free. With FocusRent, you see in one place who occupies each space, who paid on time, what is still due and what you can rent out again.',
        'audience' => 'For landlords and managers of rooms, studios, apartments, furnished units and shops in Douala.',
        'cta_demo' => 'Try the demo, no account needed',
        'cta_pricing' => 'See pricing',
    ],
    'example' => [
        'title' => 'Your check on the 5th: three doors, three situations',
        'caption' => 'Fictional example in a building in Bépanda.',
        'col_space' => 'Space',
        'col_status' => 'Status on the 5th of the month',
        'rows' => [
            [
                'space' => 'Studio B2',
                'state' => 'partial',
                'status' => 'Occupied · 50,000 FCFA received out of 75,000 · 25,000 FCFA still due',
            ],
            [
                'space' => 'Shop A1',
                'state' => 'paid',
                'status' => 'Occupied · 45,000 FCFA paid on time',
            ],
            [
                'space' => 'Room C3',
                'state' => 'free',
                'status' => 'Vacant · available to rent',
            ],
        ],
        'states' => [
            'partial' => 'Balance due',
            'paid' => 'Paid',
            'free' => 'Vacant',
        ],
        'summary' => 'That is your monthly check: 95,000 FCFA received, 25,000 FCFA still due and one room available. You know which tenant to follow up with and which space to offer on the next call.',
    ],
    'steps' => [
        'title' => 'From the first lease to the next rent payment',
        'items' => [
            [
                'icon' => 'folder-open',
                'title' => 'Find the right lease.',
                'text' => 'When you need to check a date or prepare a renewal, you find the contract for the space concerned.',
            ],
            [
                'icon' => 'bell',
                'title' => 'Follow up on the right amount.',
                'text' => 'If part of the rent has already been paid, the question is simple: how much is left to pay? Check the balance before you follow up.',
            ],
            [
                'icon' => 'cogs',
                'title' => 'Keep track of repairs.',
                'text' => 'A leak reported in a studio? Log the problem and follow the repair in the same place as the rest of your management.',
            ],
        ],
    ],
    'proof' => [
        'title' => 'Already in use in Douala',
        'text' => 'Odilon Pawa, at CTN Douala, explains that FocusRent made it simpler to keep track of more than 100 shops. He highlights how useful the alerts are to avoid missing anything.',
        'link' => 'Read the testimonial',
    ],
    'faq' => [
        'title' => 'A few questions before you start',
        'items' => [
            [
                'q' => 'Can I manage rooms and shops in the same account?',
                'a' => 'Yes. A room, a studio, an apartment, a furnished unit or a shop each counts as one rentable space. You can also manage several buildings on the same plan.',
            ],
            [
                'q' => 'How much does it cost?',
                'a' => 'The Starter plan covers up to 10 rentable spaces for :prix_min FCFA per month before tax, after a free trial of :essai.',
                'link' => 'pricing',
            ],
            [
                'q' => 'What is the difference between the demo and the trial?',
                'a' => 'The demo opens without an account and contains fictional data. The trial starts once you create your account and lets you work with your own rentals.',
            ],
        ],
        'pricing_link' => 'See plan details',
    ],
    'cta' => [
        'title' => 'Open the demo with a question in mind',
        'question' => '“If I had to check my rents today, where would I look?”',
        'button' => 'Try the demo, no account needed',
    ],
    'ai' => [
        'heading' => 'Rental management in Douala (landlords page)',
        'summary' => 'Page for landlords and property managers in Douala (rooms, studios, apartments, furnished units, shops). FocusRent shows in one place who occupies each space, who paid on time, the balance still due after a partial payment and which spaces are vacant. It also keeps leases and tracks repairs.',
    ],
];
