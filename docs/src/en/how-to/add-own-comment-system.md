---
description: Instructions on how to add custom comments for portal pages
---

# Add a comment system

Install and enable a comment plugin that supports your version of Light Portal. Available plugins include Disqus, FacebookComments, Giscus, TelegramComments, and VkComments.

1. Open the plugin's settings and enter the details required by the service.
2. Go to **Portal** → **Settings** → **Pages and blocks**, select the provider under **Show page comments**, and save.
3. Open the **Tuning** tab on each page where you want the widget to appear, enable **Allow comments**, and save the page.

To build your own comment plugin, see the [commentProviders](../plugins/all-hooks.md#commentproviders) and [comments](../plugins/all-hooks.md#comments) hooks.
