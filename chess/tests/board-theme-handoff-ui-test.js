const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');

const source = fs.readFileSync(path.join(__dirname, '../assets/js/board-preferences.js'), 'utf8');
const dom = new JSDOM('<!doctype html><body data-board-theme="modern-glass-3d"></body>', {
    url: 'https://example.test/chess/play-online.php?game=test&theme=modern-glass-3d',
    runScripts: 'outside-only'
});
dom.window.localStorage.setItem('nn_chess_board_theme', 'royal-wooden-3d');
dom.window.eval(source);
if (dom.window.document.body.dataset.boardTheme !== 'royal-wooden-3d') {
    throw new Error('The active Royal Wooden policy did not override the stale stored theme.');
}
if (dom.window.localStorage.getItem('nn_chess_board_theme') !== 'royal-wooden-3d') {
    throw new Error('The active Royal Wooden theme was not persisted.');
}
console.log('Board theme handoff browser test: PASS');
