# Development & Deployment Guide

This guide is for developers maintaining this plugin. It will not be included in the WordPress plugin repository.

## Deployment Workflow

This plugin uses GitHub Actions to automatically deploy from GitHub to the WordPress SVN repository when tags are pushed.

### Deployment Steps

1. **Update Version Number**
   - Update the version in `sl-bank-pricing.php` (Version header)
   - Update the changelog in `README.md`

2. **Commit Changes**
   ```bash
   git add .
   git commit -m "Version X.Y.Z"
   ```

3. **Create and Push Tag**
   ```bash
   git tag X.Y.Z
   git push origin main
   git push origin X.Y.Z
   ```

   The GitHub Action will automatically trigger and deploy to WordPress SVN.

### Cleaning Up Tags (If Needed)

If you need to delete and recreate a tag:

```bash
# Delete the local tag
git tag -d X.Y.Z

# Delete the remote tag
git push origin :refs/tags/X.Y.Z

# Create the correct tag
git tag X.Y.Z
git push origin X.Y.Z
```

### Example: Deploying Version 1.2.0

```bash
# Update version in sl-bank-pricing.php and README.md
# Then commit:
git add .
git commit -m "Version 1.2.0"

# Create and push the tag
git tag 1.2.0
git push origin main
git push origin 1.2.0
```

The GitHub Action will then automatically deploy this version to the WordPress SVN repository.

### GitHub Action

The deployment is handled by an automated GitHub Action workflow. This workflow:
- Triggers when a new tag is pushed
- Validates the tag format
- Deploys the code to the WordPress.org SVN repository
- Updates the plugin listing on WordPress.org

## Notes

- Always ensure your code is properly tested before creating a release tag
- Make sure all WordPress plugin standards are met before deployment
- The README.md file in this repository is user-facing and will be displayed on WordPress.org
- Do not commit development-only files (they should be in .distignore)
