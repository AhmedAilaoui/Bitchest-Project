/**
 * Utilitaires pour normaliser les URLs d'images
 */

// Imports statiques de toutes les images disponibles
import bitcoinImg from "@/assets/img/bitcoin.png";
import ethereumImg from "@/assets/img/ethereum.png";
import rippleImg from "@/assets/img/ripple.png";
import litecoinImg from "@/assets/img/litecoin.png";
import cardanoImg from "@/assets/img/cardano.png";
import bitcoinCashImg from "@/assets/img/bitcoin-cash.png";
import dashImg from "@/assets/img/dash.png";
import nemImg from "@/assets/img/nem.png";
import stellarImg from "@/assets/img/stellar.png";
import iotaImg from "@/assets/img/iota.png";

/**
 * Mapping des noms de cryptos vers les imports d'images locaux
 */
const cryptoImageMap = {
  // Par nom
  bitcoin: bitcoinImg,
  ethereum: ethereumImg,
  ripple: rippleImg,
  litecoin: litecoinImg,
  cardano: cardanoImg,
  polkadot: "", // Pas d'image disponible
  "bitcoin-cash": bitcoinCashImg,
  bitcoincash: bitcoinCashImg,
  "bitcoin cash": bitcoinCashImg,
  dash: dashImg,
  nem: nemImg,
  stellar: stellarImg,
  iota: iotaImg,
  // Par symbole
  btc: bitcoinImg,
  eth: ethereumImg,
  xrp: rippleImg,
  ltc: litecoinImg,
  ada: cardanoImg,
  bch: bitcoinCashImg,
  xlm: stellarImg,
  miota: iotaImg,
  iot: iotaImg,
  xem: nemImg,
};

/**
 * Extrait le nom du fichier depuis un chemin d'image
 * @param {string} imagePath - Le chemin de l'image
 * @returns {string} - Le nom du fichier
 */
function extractFileName(imagePath) {
  if (!imagePath) return "";

  // Retirer les chemins avant le nom du fichier
  let fileName = imagePath.split("/").pop();
  fileName = fileName.split("\\").pop();

  // Retirer les paramètres de requête si présents
  fileName = fileName.split("?")[0];

  return fileName.toLowerCase();
}

/**
 * Normalise une URL d'image depuis le backend vers les assets locaux
 * @param {string} imagePath - Le chemin de l'image depuis le backend
 * @param {string} cryptoName - Le nom de la cryptomonnaie (optionnel, pour le mapping)
 * @param {string} cryptoSymbol - Le symbole de la cryptomonnaie (optionnel, pour le mapping)
 * @returns {string} - URL normalisée pointant vers les assets locaux
 */
export function normalizeImageUrl(
  imagePath,
  cryptoName = null,
  cryptoSymbol = null
) {
  // Si c'est déjà une URL complète (http:// ou https://), la retourner telle quelle
  if (
    imagePath &&
    (imagePath.startsWith("http://") || imagePath.startsWith("https://"))
  ) {
    return imagePath;
  }

  // Si c'est déjà un chemin d'asset local (import statique), le retourner tel quel
  if (
    imagePath &&
    (imagePath.startsWith("@/assets/") ||
      imagePath.startsWith("/img/") ||
      imagePath.startsWith("/assets/") ||
      imagePath.includes("assets/img"))
  ) {
    return imagePath;
  }

  // Essayer d'abord avec le symbole (plus fiable)
  if (cryptoSymbol) {
    const symbolKey = cryptoSymbol.toLowerCase().trim();
    if (cryptoImageMap[symbolKey] && cryptoImageMap[symbolKey] !== "") {
      return cryptoImageMap[symbolKey];
    }
  }

  // Ensuite essayer avec le nom de crypto
  if (cryptoName) {
    const cryptoKey = cryptoName.toLowerCase().trim().replace(/\s+/g, "-");

    // Essayer directement avec le nom
    if (cryptoImageMap[cryptoKey] && cryptoImageMap[cryptoKey] !== "") {
      return cryptoImageMap[cryptoKey];
    }

    // Essayer avec différentes variations
    const variations = [
      cryptoKey.replace("-", ""),
      cryptoKey.replace(" ", "-"),
      cryptoKey.replace("_", "-"),
      cryptoKey.replace(/\s+/g, ""),
    ];

    for (const variation of variations) {
      if (cryptoImageMap[variation] && cryptoImageMap[variation] !== "") {
        return cryptoImageMap[variation];
      }
    }
  }

  // Si on a un chemin d'image, extraire le nom du fichier et essayer de le mapper
  if (imagePath) {
    const fileName = extractFileName(imagePath);
    const baseName = fileName
      .replace(".png", "")
      .replace(".jpg", "")
      .replace(".jpeg", "")
      .toLowerCase()
      .trim();

    if (cryptoImageMap[baseName] && cryptoImageMap[baseName] !== "") {
      return cryptoImageMap[baseName];
    }
  }

  // Si aucune correspondance n'est trouvée, retourner une chaîne vide
  return "";
}

/**
 * Construit une URL complète pour une image depuis le backend
 * @param {string} imagePath - Le chemin de l'image depuis le backend
 * @param {string} baseUrl - URL de base du backend (optionnel)
 * @returns {string} - URL complète pour l'image
 */
export function getFullImageUrl(imagePath, baseUrl = null) {
  if (!imagePath) {
    return "";
  }

  // Si c'est déjà une URL complète, la retourner telle quelle
  if (imagePath.startsWith("http://") || imagePath.startsWith("https://")) {
    return imagePath;
  }

  // Normaliser le chemin
  const normalizedPath = normalizeImageUrl(imagePath);

  // Si une baseUrl est fournie, construire l'URL complète
  if (baseUrl) {
    // Retirer le /api de la baseUrl si présent
    const cleanBaseUrl = baseUrl.replace("/api", "");
    return `${cleanBaseUrl}${normalizedPath}`;
  }

  // Sinon, retourner le chemin normalisé (sera relatif au frontend)
  return normalizedPath;
}
