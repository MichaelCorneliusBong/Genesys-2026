<?php

namespace App\Genesys;

class CardPool
{
    /**
     * Card names synced from the YGOPRODeck API by `genesys:sync-card-pool`.
     *
     * Ordered by card type: Monsters (Normal, Ritual, Effect, Fusion,
     * Synchro, Xyz, Pendulum, Link), then Spells, then Traps.
     */
    public static function cards(): array
    {
        return [

            // Normal Monsters
            'Blue-Eyes White Dragon',
            'Celtic Guardian',
            'Curse of Dragon',
            'Dark Magician',
            'Elemental HERO Avian',
            'Elemental HERO Burstinatrix',
            'Elemental HERO Clayman',
            'Elemental HERO Neos',
            'Elemental HERO Sparkman',
            'Gaia The Fierce Knight',
            'Left Arm of the Forbidden One',
            'Left Leg of the Forbidden One',
            'Red-Eyes Black Dragon',
            'Right Arm of the Forbidden One',
            'Right Leg of the Forbidden One',
            'Summoned Skull',

            // Ritual Monsters
            'Black Luster Soldier',

            // Effect Monsters
            'Ash Blossom & Joyous Spring',
            'Blue-Eyes Alternative White Dragon',
            'Blue-Eyes Jet Dragon',
            'Buster Blader',
            'Cyber Dragon',
            'Dark Magician Girl',
            'Dictator of D.',
            'Effect Veiler',
            'Elemental HERO Bubbleman',
            'Exodia the Forbidden One',
            'Galaxy-Eyes Photon Dragon',
            'Ghost Ogre & Snow Rabbit',
            'Jinzo',
            'Maiden of White',
            'Maxx "C"',
            'Nibiru, the Primal Being',
            'Sage with Eyes of Blue',
            'The White Stone of Ancients',

            // Fusion Monsters
            'Blue-Eyes Tyrant Dragon',
            'Elemental HERO Flame Wingman',
            'Starving Venom Fusion Dragon',

            // Synchro Monsters
            'Ancient Fairy Dragon',
            'Azure-Eyes Silver Dragon',
            'Black Rose Dragon',
            'Blue-Eyes Spirit Dragon',
            'Clear Wing Synchro Dragon',
            'Junk Warrior',
            'Red Dragon Archfiend',
            'Stardust Dragon',

            // Xyz Monsters
            'Dark Rebellion Xyz Dragon',
            'Number 17: Leviathan Dragon',
            'Number 39: Utopia',

            // Pendulum Monsters
            'Odd-Eyes Pendulum Dragon',

            // Link Monsters
            'Accesscode Talker',
            'Borreload Dragon',
            'Decode Talker',
            'Firewall Dragon',
            'Hieratic Seal of the Heavenly Spheres',

            // Spells
            'Bingo Machine, Go!!!',
            'Called by the Grave',
            'Crossout Designator',
            'Dark Hole',
            'Monster Reborn',
            'Pot of Greed',
            'The Melody of Awakening Dragon',
            'Trade-In',
            'Ultimate Fusion',

            // Traps
            'Infinite Impermanence',
            'Mirror Force',
            'Solemn Judgment',
            'True Light',

        ];
    }
}
