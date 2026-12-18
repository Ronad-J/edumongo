const path = require("path");
const MiniCssExtractPlugin = require("mini-css-extract-plugin");

module.exports = (env, argv) => {
  const isProd = argv.mode === "production";

  return {
    entry: {
      app: "./src/js/app.js",
      dashboard: "./src/js/dashboard.js",
    },
    output: {
      path: path.resolve(__dirname, "../public/dist"),
      filename: "[name].bundle.js",
      clean: true,
    },
    module: {
      rules: [
        {
          test: /\.js$/i,
          exclude: /node_modules/,
          parser: { sourceType: "module" },
        },
        {
          test: /\.css$/i,
          use: [MiniCssExtractPlugin.loader, "css-loader"],
        },
      ],
    },
    plugins: [new MiniCssExtractPlugin({ filename: "[name].bundle.css" })],
    devtool: isProd ? false : "source-map",
  };
};
