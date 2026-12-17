module.exports = {
	tagFormat: "${version}",
	branches: ["production"],
	plugins: [
		["@semantic-release/npm", { npmPublish: false }],
		[
			"@semantic-release/commit-analyzer",
			{
				preset: "angular",
				releaseRules: [
					{ type: "compat", release: "patch" },
					{ type: "docs", release: "patch" },
				],
			},
		],
		"@semantic-release/github",
		[
			"semantic-release-plugin-update-version-in-files",
			{
				files: [
					"send-emails-with-resend.php",
					"readme.txt",
				],
				placeholder: "0.0.0-development",
			},
		],
	],
};