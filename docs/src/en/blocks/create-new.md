---
description: Brief description of the block creation interface
order: 2
---

# Add block

To add a block, click a type in the block creation menu. You can [enable plugins](../plugins/manage) that add block types or content formats.

Depending on the type of block, various settings will be available, spread across different tabs.

## Block types

### Built-in content types

- **BBC**: Allows BBCode markup for content
- **HTML**: Raw HTML content
- **PHP**: Executable PHP code (admin only)

### Plugin-based blocks

Blocks from plugins extend functionality. Examples:

- **Markdown**: Enables Markdown syntax for content
- **ArticleList**: Displays articles from topics/pages with customizable display options
- **Calculator**: Interactive calculator widget
- **BoardStats**: Forum board statistics
- **News**: Latest announcements
- **Polls**: Active forum polls
- **RecentPosts**: Recent forum activity
- **UserInfo**: Current user details
- **WhosOnline**: Online users list

## Content tab

Here you can configure:

- title
- note
- content (for some blocks only)

![Content tab](content_tab.png)

## Access and placement tab

Here you can configure:

- placement
- permissions
- areas

![Access tab](access_tab.png)

## Appearance tab

Where the block type supports it, use **CSS title class** and **CSS content class** to style the header and body. Each selector includes accent and contrast styles.

![Appearance tab](appearance_tab.png)

## Tuning tab

Block-specific tuners are usually available on the **Tuning** tab.

![Tuning tab](tuning_tab.png)

Plugins can add their own customizations to any of these sections, depending on the developers' intentions.
