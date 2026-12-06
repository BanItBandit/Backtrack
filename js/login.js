const covers = [
  "shantae-riskys-revenge.jpg",
  "the-last-of-us.jpg",
  "pokemon-lets-go-pikachu.jpg",
  "bayonetta.jpg",
  "dead-by-daylight.jpg",
  "phoenix-wright-ace-attorney.jpg",
  "sonic-mania.jpg",
  "super-mario-3d-world.jpg",
  "mario-kart-world.jpg",
  "final-fantasy-vii.jpg",
  "bioshock-infinite-the-complete-edition.jpg",
  "forza-horizon-5.jpg",
  "tempest-2000.jpg",
  "jet-set-radio.jpg",
  "halo-combat-evolved.jpg",
  "god-of-war.jpg",
  "monument-valley.jpg",
  "undertale.jpg",
  "mario-kart-8-deluxe.jpg",
  "the-legend-of-zelda-ocarina-of-time.jpg",
  "shadow-of-the-colossus.jpg",
  "red-dead-redemption.jpg",
  "sonic-the-hedgehog-2.jpg",
  "untitled-goose-game.jpg",
  "nights-into-dreams.jpg",
  "doom.jpg",
  "splatoon-2.jpg",
  "animal-crossing-new-horizons.jpg",
  "pokemon-gold.jpg",
  "metroid-dread.jpg",
  "metroid-prime.jpg",
  "fire-emblem-awakening.jpg",
  "disco-elysium.jpg",
  "the-legend-of-zelda-breath-of-the-wild.jpg",
  "street-fighter-ii.jpg",
  "super-smash-bros-ultimate.jpg",
  "persona-4-golden.jpg",
  "streets-of-rage-2.jpg",
  "persona-5-royal.jpg",
  "stardew-valley.jpg",
  "mario-party-superstars.jpg",
  "advance-wars.jpg",
  "rocket-league.jpg",
  "super-mario-odyssey.jpg",
  "forza-horizon-4.jpg",
  "mega-man-11.jpg",
  "ms-pac-man.jpg",
  "sonic-the-hedgehog.jpg",
  "super-mario-bros.jpg",
  "xenoblade-chronicles-definitive-edition.jpg",
  "astro-bot.jpg",
  "super-metroid.jpg",
  "portal-2.jpg",
  "fire-emblem-three-houses.jpg",
  "castlevania-symphony-of-the-night.jpg",
  "minecraft.jpg",
  "gears-of-war.jpg",
  "wii-sports.jpg",
  "professor-layton-and-the-curious-village.jpg",
  "pac-man-museum-plus.jpg"
];

const columnCount = 4;
const coversPerColumn = Math.ceil(covers.length / columnCount);

for (let c = 0; c < columnCount; c++) {
  const column = document.createElement("div");
  column.className = "column";

  const track = document.createElement("div");
  track.className = "track";

  column.append(track);
  for (let copy = 0; copy < 2; copy++) {
    for (let i = 0; i < coversPerColumn; i++) {
      const tile = document.createElement("div");
      tile.className = "tile";

      const img = document.createElement("img");
      img.src = "../images/covers/" + covers[(i + c * coversPerColumn) % covers.length];

      tile.append(img);
      track.append(tile);
    }
  }
  document.querySelector(".game-art").append(column);
}