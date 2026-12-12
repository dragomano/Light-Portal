import { build } from 'vite';
import { copyFile, mkdir } from 'node:fs/promises';
import { basename, resolve } from 'node:path';

const dist = './src/Sources/LightPortal/Plugins';

async function buildMemory() {
  await build({
    build: {
      emptyOutDir: false,
      outDir: resolve(dist, 'Memory'),
      rolldownOptions: {
        input: 'resources/js/apps/memory_plugin.js',
        output: {
          entryFileNames: 'memory.js',
        },
      },
    },
  });
}

async function buildChessBoard() {
  const outDir = resolve(dist, 'ChessBoard');

  await build({
    build: {
      emptyOutDir: false,
      outDir,
      rolldownOptions: {
        input: 'resources/js/apps/chessboard_plugin.js',
        output: {
          entryFileNames: 'chessboard.js',
        },
      },
    },
  });

  const style = import.meta.resolve('@dragomano/chess-board/style.css');
  await copyFile(new URL(style), resolve(outDir, 'chessboard.css'));

  const assets = {
    images: ['standard.svg', 'staunty.svg', 'markers.svg'],
    stockfish: ['stockfish/stockfish-19-lite-single.js', 'stockfish/stockfish-19-lite-single.wasm'],
  };

  for (const [directory, files] of Object.entries(assets)) {
    const destination = resolve(outDir, directory);
    await mkdir(destination, { recursive: true });

    for (const file of files) {
      const source = import.meta.resolve(`@dragomano/chess-board/assets/${file}`);
      await copyFile(new URL(source), resolve(destination, basename(file)));
    }
  }
}

async function buildAll() {
  await buildMemory();
  await buildChessBoard();
}

buildAll().catch((err) => {
  console.error(err);
  process.exit(1);
});
