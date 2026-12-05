---
description: Information on how to update the portal
order: 2
---

# Updating

Update Light Portal and its installed plugins together. Use plugin releases that support the Light Portal version you are installing. If you maintain a custom plugin, update it for the current [plugin API](../plugins/create-new.md) and [portal hooks](../plugins/all-hooks.md) before upgrading.

If the changelog contains no specific update instructions for the latest version, you can update by extracting the `Themes` and `Sources` directories to your forum root, overwriting existing files.

However, for a clean installation, we recommend uninstalling the current version first.

:::info Note

If the new version can be installed without removing the previous one, the "Upgrade" button will appear instead of the "Install" button:

![Updating](upgrade.png)

:::
