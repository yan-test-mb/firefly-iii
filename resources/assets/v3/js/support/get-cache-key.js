/*
 * load-translations.js
 * Copyright (c) 2023 james@firefly-iii.org
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

import store from "store";
import formatDate from "./../util/format-date.js";

function getCacheKey(string, params) {
    const lastActivity = store.get("lastActivity");
    let newParams = { lastActivity: lastActivity, key: string };

    for (const key in params) {
        if (Object.hasOwn(params, key)) {
            if (params[key] === null || params[key] === undefined) {
                newParams[key] = "";
                continue;
            }
            if (params[key] instanceof Date) {
                newParams[key] = formatDate(params[key], "yMMdd");
                continue;
            }
            newParams[key] = params[key];
        }
    }
    return "dcx_" + md5(JSON.stringify(newParams)).substring(0, 12) + lastActivity;
}

//  Formatted version of a popular md5 implementation
//  Original copyright (c) Paul Johnston & Greg Holt.
//  The function itself is now 42 lines long.

function md5(inputString) {
    var hexDigits = "0123456789abcdef";
    function wordToHex(word) {
        var byteIndex,
            hexString = "";
        for (byteIndex = 0; byteIndex <= 3; byteIndex++) hexString += hexDigits.charAt((word >> (byteIndex * 8 + 4)) & 0x0f) + hexDigits.charAt((word >> (byteIndex * 8)) & 0x0f);
        return hexString;
    }
    function addUnsigned(firstNumber, secondNumber) {
        var lowBits = (firstNumber & 0xffff) + (secondNumber & 0xffff);
        var highBits = (firstNumber >> 16) + (secondNumber >> 16) + (lowBits >> 16);
        return (highBits << 16) | (lowBits & 0xffff);
    }
    function rotateLeft(word, shiftCount) {
        return (word << shiftCount) | (word >>> (32 - shiftCount));
    }
    function commonStep(mixedValue, wordA, wordB, messageWord, shiftCount, additiveConstant) {
        return addUnsigned(rotateLeft(addUnsigned(addUnsigned(wordA, mixedValue), addUnsigned(messageWord, additiveConstant)), shiftCount), wordB);
    }
    function roundOneStep(wordA, wordB, wordC, wordD, messageWord, shiftCount, additiveConstant) {
        return commonStep((wordB & wordC) | (~wordB & wordD), wordA, wordB, messageWord, shiftCount, additiveConstant);
    }
    function roundTwoStep(wordA, wordB, wordC, wordD, messageWord, shiftCount, additiveConstant) {
        return commonStep((wordB & wordD) | (wordC & ~wordD), wordA, wordB, messageWord, shiftCount, additiveConstant);
    }
    function roundThreeStep(wordA, wordB, wordC, wordD, messageWord, shiftCount, additiveConstant) {
        return commonStep(wordB ^ wordC ^ wordD, wordA, wordB, messageWord, shiftCount, additiveConstant);
    }
    function roundFourStep(wordA, wordB, wordC, wordD, messageWord, shiftCount, additiveConstant) {
        return commonStep(wordC ^ (wordB | ~wordD), wordA, wordB, messageWord, shiftCount, additiveConstant);
    }
    function stringToBlocks(inputText) {
        var index;
        var nblk = ((inputText.length + 8) >> 6) + 1;
        var blks = new Array(nblk * 16);
        for (index = 0; index < nblk * 16; index++) blks[index] = 0;
        for (index = 0; index < inputText.length; index++) blks[index >> 2] |= inputText.charCodeAt(index) << ((index % 4) * 8);
        blks[index >> 2] |= 0x80 << ((index % 4) * 8);
        blks[nblk * 16 - 2] = inputText.length * 8;
        return blks;
    }
    var index,
        messageWords = stringToBlocks("" + inputString),
        wordA = 1732584193,
        wordB = -271733879,
        wordC = -1732584194,
        wordD = 271733878,
        previousWordA,
        previousWordB,
        previousWordC,
        previousWordD;
    for (index = 0; index < messageWords.length; index += 16) {
        previousWordA = wordA;
        previousWordB = wordB;
        previousWordC = wordC;
        previousWordD = wordD;
        wordA = roundOneStep(wordA, wordB, wordC, wordD, messageWords[index + 0], 7, -680876936);
        wordD = roundOneStep(wordD, wordA, wordB, wordC, messageWords[index + 1], 12, -389564586);
        wordC = roundOneStep(wordC, wordD, wordA, wordB, messageWords[index + 2], 17, 606105819);
        wordB = roundOneStep(wordB, wordC, wordD, wordA, messageWords[index + 3], 22, -1044525330);
        wordA = roundOneStep(wordA, wordB, wordC, wordD, messageWords[index + 4], 7, -176418897);
        wordD = roundOneStep(wordD, wordA, wordB, wordC, messageWords[index + 5], 12, 1200080426);
        wordC = roundOneStep(wordC, wordD, wordA, wordB, messageWords[index + 6], 17, -1473231341);
        wordB = roundOneStep(wordB, wordC, wordD, wordA, messageWords[index + 7], 22, -45705983);
        wordA = roundOneStep(wordA, wordB, wordC, wordD, messageWords[index + 8], 7, 1770035416);
        wordD = roundOneStep(wordD, wordA, wordB, wordC, messageWords[index + 9], 12, -1958414417);
        wordC = roundOneStep(wordC, wordD, wordA, wordB, messageWords[index + 10], 17, -42063);
        wordB = roundOneStep(wordB, wordC, wordD, wordA, messageWords[index + 11], 22, -1990404162);
        wordA = roundOneStep(wordA, wordB, wordC, wordD, messageWords[index + 12], 7, 1804603682);
        wordD = roundOneStep(wordD, wordA, wordB, wordC, messageWords[index + 13], 12, -40341101);
        wordC = roundOneStep(wordC, wordD, wordA, wordB, messageWords[index + 14], 17, -1502002290);
        wordB = roundOneStep(wordB, wordC, wordD, wordA, messageWords[index + 15], 22, 1236535329);
        wordA = roundTwoStep(wordA, wordB, wordC, wordD, messageWords[index + 1], 5, -165796510);
        wordD = roundTwoStep(wordD, wordA, wordB, wordC, messageWords[index + 6], 9, -1069501632);
        wordC = roundTwoStep(wordC, wordD, wordA, wordB, messageWords[index + 11], 14, 643717713);
        wordB = roundTwoStep(wordB, wordC, wordD, wordA, messageWords[index + 0], 20, -373897302);
        wordA = roundTwoStep(wordA, wordB, wordC, wordD, messageWords[index + 5], 5, -701558691);
        wordD = roundTwoStep(wordD, wordA, wordB, wordC, messageWords[index + 10], 9, 38016083);
        wordC = roundTwoStep(wordC, wordD, wordA, wordB, messageWords[index + 15], 14, -660478335);
        wordB = roundTwoStep(wordB, wordC, wordD, wordA, messageWords[index + 4], 20, -405537848);
        wordA = roundTwoStep(wordA, wordB, wordC, wordD, messageWords[index + 9], 5, 568446438);
        wordD = roundTwoStep(wordD, wordA, wordB, wordC, messageWords[index + 14], 9, -1019803690);
        wordC = roundTwoStep(wordC, wordD, wordA, wordB, messageWords[index + 3], 14, -187363961);
        wordB = roundTwoStep(wordB, wordC, wordD, wordA, messageWords[index + 8], 20, 1163531501);
        wordA = roundTwoStep(wordA, wordB, wordC, wordD, messageWords[index + 13], 5, -1444681467);
        wordD = roundTwoStep(wordD, wordA, wordB, wordC, messageWords[index + 2], 9, -51403784);
        wordC = roundTwoStep(wordC, wordD, wordA, wordB, messageWords[index + 7], 14, 1735328473);
        wordB = roundTwoStep(wordB, wordC, wordD, wordA, messageWords[index + 12], 20, -1926607734);
        wordA = roundThreeStep(wordA, wordB, wordC, wordD, messageWords[index + 5], 4, -378558);
        wordD = roundThreeStep(wordD, wordA, wordB, wordC, messageWords[index + 8], 11, -2022574463);
        wordC = roundThreeStep(wordC, wordD, wordA, wordB, messageWords[index + 11], 16, 1839030562);
        wordB = roundThreeStep(wordB, wordC, wordD, wordA, messageWords[index + 14], 23, -35309556);
        wordA = roundThreeStep(wordA, wordB, wordC, wordD, messageWords[index + 1], 4, -1530992060);
        wordD = roundThreeStep(wordD, wordA, wordB, wordC, messageWords[index + 4], 11, 1272893353);
        wordC = roundThreeStep(wordC, wordD, wordA, wordB, messageWords[index + 7], 16, -155497632);
        wordB = roundThreeStep(wordB, wordC, wordD, wordA, messageWords[index + 10], 23, -1094730640);
        wordA = roundThreeStep(wordA, wordB, wordC, wordD, messageWords[index + 13], 4, 681279174);
        wordD = roundThreeStep(wordD, wordA, wordB, wordC, messageWords[index + 0], 11, -358537222);
        wordC = roundThreeStep(wordC, wordD, wordA, wordB, messageWords[index + 3], 16, -722521979);
        wordB = roundThreeStep(wordB, wordC, wordD, wordA, messageWords[index + 6], 23, 76029189);
        wordA = roundThreeStep(wordA, wordB, wordC, wordD, messageWords[index + 9], 4, -640364487);
        wordD = roundThreeStep(wordD, wordA, wordB, wordC, messageWords[index + 12], 11, -421815835);
        wordC = roundThreeStep(wordC, wordD, wordA, wordB, messageWords[index + 15], 16, 530742520);
        wordB = roundThreeStep(wordB, wordC, wordD, wordA, messageWords[index + 2], 23, -995338651);
        wordA = roundFourStep(wordA, wordB, wordC, wordD, messageWords[index + 0], 6, -198630844);
        wordD = roundFourStep(wordD, wordA, wordB, wordC, messageWords[index + 7], 10, 1126891415);
        wordC = roundFourStep(wordC, wordD, wordA, wordB, messageWords[index + 14], 15, -1416354905);
        wordB = roundFourStep(wordB, wordC, wordD, wordA, messageWords[index + 5], 21, -57434055);
        wordA = roundFourStep(wordA, wordB, wordC, wordD, messageWords[index + 12], 6, 1700485571);
        wordD = roundFourStep(wordD, wordA, wordB, wordC, messageWords[index + 3], 10, -1894986606);
        wordC = roundFourStep(wordC, wordD, wordA, wordB, messageWords[index + 10], 15, -1051523);
        wordB = roundFourStep(wordB, wordC, wordD, wordA, messageWords[index + 1], 21, -2054922799);
        wordA = roundFourStep(wordA, wordB, wordC, wordD, messageWords[index + 8], 6, 1873313359);
        wordD = roundFourStep(wordD, wordA, wordB, wordC, messageWords[index + 15], 10, -30611744);
        wordC = roundFourStep(wordC, wordD, wordA, wordB, messageWords[index + 6], 15, -1560198380);
        wordB = roundFourStep(wordB, wordC, wordD, wordA, messageWords[index + 13], 21, 1309151649);
        wordA = roundFourStep(wordA, wordB, wordC, wordD, messageWords[index + 4], 6, -145523070);
        wordD = roundFourStep(wordD, wordA, wordB, wordC, messageWords[index + 11], 10, -1120210379);
        wordC = roundFourStep(wordC, wordD, wordA, wordB, messageWords[index + 2], 15, 718787259);
        wordB = roundFourStep(wordB, wordC, wordD, wordA, messageWords[index + 9], 21, -343485551);
        wordA = addUnsigned(wordA, previousWordA);
        wordB = addUnsigned(wordB, previousWordB);
        wordC = addUnsigned(wordC, previousWordC);
        wordD = addUnsigned(wordD, previousWordD);
    }
    return wordToHex(wordA) + wordToHex(wordB) + wordToHex(wordC) + wordToHex(wordD);
}

export { getCacheKey };
