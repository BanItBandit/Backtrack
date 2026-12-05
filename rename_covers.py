
from pathlib import Path
import sys
import uuid

# This script expects the covers folder to be beside this file.
COVERS_DIR = Path(__file__).resolve().parent / "images" / "covers"

# Existing filename -> new filename
RENAMES = {
    "aceattorney.jpg": "phoenix-wright-ace-attorney.jpg",
    "advancewars.jpg": "advance-wars.jpg",
    "animalcrossing.jpeg": "animal-crossing-new-horizons.jpg",
    "astrobot.jpg": "astro-bot.jpg",
    "bayonetta.jpeg": "bayonetta.jpg",
    "bioshock.jpeg": "bioshock-infinite-the-complete-edition.jpg",
    "bloodborne.jpg": "bloodborne.jpg",
    "castlevaniasymphonyofthenight.jpg": "castlevania-symphony-of-the-night.jpg",
    "deadbydaylight.jpg": "dead-by-daylight.jpg",
    "discoelysium.jpg": "disco-elysium.jpg",
    "doom.jpeg": "doom.jpg",
    "finalfantasy.jpeg": "final-fantasy-vii.jpg",
    "fireemblem.jpeg": "fire-emblem-three-houses.jpg",
    "fireemblemawakening.jpg": "fire-emblem-awakening.jpg",
    "forzahorizon4.jpg": "forza-horizon-4.jpg",
    "forzahorizon5.jpg": "forza-horizon-5.jpg",
    "gearsofwar.jpg": "gears-of-war.jpg",
    "godofwar.jpg": "god-of-war.jpg",
    "goosegame.jpeg": "untitled-goose-game.jpg",
    "halocombatevolved.jpg": "halo-combat-evolved.jpg",
    "jetsetradio.jpg": "jet-set-radio.jpg",
    "mario.jpeg": "super-mario-odyssey.jpg",
    "mariokart.jpeg": "mario-kart-8-deluxe.jpg",
    "mariokartworld.jpg": "mario-kart-world.jpg",
    "marioparty.jpeg": "mario-party-superstars.jpg",
    "megaman.jpeg": "mega-man-11.jpg",
    "metroid.jpeg": "metroid-dread.jpg",
    "metroidprime.jpeg": "metroid-prime.jpg",
    "minecraft.jpeg": "minecraft.jpg",
    "monumentvalley.jpg": "monument-valley.jpg",
    "mspacman.jpg": "ms-pac-man.jpg",
    "nightsintodreams.jpg": "nights-into-dreams.jpg",
    "pacman.jpeg": "pac-man-museum-plus.jpg",
    "patapon.jpg": "patapon.jpg",
    "persona4golden.jpg": "persona-4-golden.jpg",
    "persona5.jpeg": "persona-5-royal.jpg",
    "pitfall.jpg": "pitfall.jpg",
    "pokemon.jpeg": "pokemon-lets-go-pikachu.jpg",
    "pokemongold.jpg": "pokemon-gold.jpg",
    "portal2.jpg": "portal-2.jpg",
    "proflaytonvillage.jpg": "professor-layton-and-the-curious-village.jpg",
    "reddeadredemption.jpg": "red-dead-redemption.jpg",
    "rocket.jpeg": "rocket-league.jpg",
    "shadowofthecolossus.jpg": "shadow-of-the-colossus.jpg",
    "shantaeriskysrevenge.jpg": "shantae-riskys-revenge.jpg",
    "smash.jpeg": "super-smash-bros-ultimate.jpg",
    "sonic.jpeg": "sonic-mania.jpg",
    "sonic.jpg": "sonic-the-hedgehog.jpg",
    "sonic2.jpg": "sonic-the-hedgehog-2.jpg",
    "splatoon.jpeg": "splatoon-2.jpg",
    "stardew.jpeg": "stardew-valley.jpg",
    "streetfighterII.jpg": "street-fighter-ii.jpg",
    "streetsofrage2.jpg": "streets-of-rage-2.jpg",
    "supermario3dworld.jpg": "super-mario-3d-world.jpg",
    "supermariobros.jpg": "super-mario-bros.jpg",
    "supermetroid.jpg": "super-metroid.jpg",
    "tempest2000.jpg": "tempest-2000.jpg",
    "tetris.jpg": "tetris.jpg",
    "thelastofus.jpg": "the-last-of-us.jpg",
    "undertale.jpeg": "undertale.jpg",
    "wiisports.jpg": "wii-sports.jpg",
    "xenoblade.jpeg": "xenoblade-chronicles-definitive-edition.jpg",
    "zelda.jpeg": "the-legend-of-zelda-breath-of-the-wild.jpg",
    "zeldaoot.jpg": "the-legend-of-zelda-ocarina-of-time.jpg",
}

def main():
    apply_changes = "--apply" in sys.argv

    if not COVERS_DIR.is_dir():
        print(f"ERROR: Covers folder not found: {COVERS_DIR}")
        return

    missing = [
        old for old in RENAMES
        if not (COVERS_DIR / old).is_file()
    ]

    if missing:
        print("ERROR: These source files are missing:")
        for filename in missing:
            print(f"  {filename}")
        return

    sources = set(RENAMES)

    conflicts = [
        new for old, new in RENAMES.items()
        if (COVERS_DIR / new).exists() and new not in sources
    ]

    if conflicts:
        print("ERROR: These destination filenames already exist:")
        for filename in conflicts:
            print(f"  {filename}")
        return

    print("Cover filename changes:\n")

    for old, new in RENAMES.items():
        print(f"{old}  ->  {new}")

    if not apply_changes:
        print("\nPREVIEW ONLY. No files were renamed.")
        print("Run with --apply to perform the renaming.")
        return

    # First move everything to temporary names to avoid collisions.
    temporary = {}

    for old in RENAMES:
        temp_name = f".rename-{uuid.uuid4().hex}.tmp"
        source = COVERS_DIR / old
        temp = COVERS_DIR / temp_name
        source.rename(temp)
        temporary[old] = temp

    # Then move the temporary files to their final names.
    for old, new in RENAMES.items():
        temporary[old].rename(COVERS_DIR / new)

    print(f"\nSuccessfully renamed {len(RENAMES)} cover files.")

if __name__ == "__main__":
    main()
