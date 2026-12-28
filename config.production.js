/*
|-------------------------------------------------------------------------------
| Production config                       https://maizzle.com/docs/environments
|-------------------------------------------------------------------------------
|
| This is where you define settings that optimize your emails for production.
| These will be merged on top of the base config.js, so you only need to
| specify the options that are changing.
|
*/

import autoprefixer from 'autoprefixer'
import { config } from 'dotenv'
import { copyFileSync, mkdirSync } from 'node:fs'
import { readdir, rm } from 'node:fs/promises'
import { join, relative } from 'node:path'
import process from 'node:process'

config()

/** @type {import('@maizzle/framework').Config} */
export default {
    baseURL: {
        url: process.env.APP_URL,
        tags: ['img', 'link'],
    },

    css: {
        //tailwind: ,
        //inline: true,
        //purge: true,
        //shorthand: true
    },
    components: {
        folders: ['mail/components', 'mail/layouts', 'mail/templates'],
    },
    server: {
        watch: ['mail/components/*', 'mail/layouts/*', 'mail/templates/**/*',],
    },
    build: {
        content: [
            'mail/templates/**/*.{html,blade.php}',
        ],
        output: {
            path: 'mail/output',
            //path: 'resources/views/mail',
            extension: 'blade.php',
        },
        // static: {
        //     source: 'mail/images',
        //     destination: 'public/images',
        // },
    },
    expressions: {
        //delimiters: ['[[', ']]'],
        //unescapeDelimiters: ['[[[', ']]]'],
    },
    posthtml: {
        options: {
            directives: [
                { name: '?php', start: '<', end: '>' },
            ]
        }
    },
    postcss: {
        plugins: [
            autoprefixer,
        ],
        options: {
            map: true,
        }
    },
    replaceStrings: {
        '&gt;': '>',
    },
    afterBuild: async ({ files }) => {
        const sourceDir = join(process.cwd(), 'mail/output')
        const destDir = join(process.cwd(), 'resources/views/mail')
        const imagesSourceDir = join(process.cwd(), 'mail/images')
        const imagesDestDir = join(process.cwd(), 'public/images')

        try {
            // Recursively copy files, removing the mail/templates/ prefix
            const copyFilesRecursive = async (src) => {
                const entries = await readdir(src, { withFileTypes: true })

                for (const entry of entries) {
                    const srcPath = join(src, entry.name)

                    if (entry.isDirectory()) {
                        // Recurse into subdirectory without creating it yet
                        await copyFilesRecursive(srcPath)
                    } else {
                        // For files, compute clean path and copy
                        const relPath = relative(sourceDir, srcPath)
                        let cleanPath = relPath
                            .replace(/^mail[\\\/]templates[\\\/]/, '')
                            .replace(/^mail[\\\/]/, '')

                        // Fix double .blade.blade.php extensions
                        cleanPath = cleanPath.replace(/\.blade\.blade\.php$/, '.blade.php')

                        // Convert .html to .blade.php
                        cleanPath = cleanPath.replace(/\.html$/, '.blade.php')

                        const destPath = join(destDir, cleanPath)

                        // Create parent directory if needed
                        mkdirSync(join(destPath, '..'), { recursive: true })
                        copyFileSync(srcPath, destPath)
                    }
                }
            }

            // Copy images recursively
            const copyImagesRecursive = async (src) => {
                try {
                    const entries = await readdir(src, { withFileTypes: true })

                    for (const entry of entries) {
                        const srcPath = join(src, entry.name)

                        if (entry.isDirectory()) {
                            await copyImagesRecursive(srcPath)
                        } else {
                            const relPath = relative(imagesSourceDir, srcPath)
                            const destPath = join(imagesDestDir, relPath)

                            mkdirSync(join(destPath, '..'), { recursive: true })
                            copyFileSync(srcPath, destPath)
                        }
                    }
                } catch (err) {
                    // Images directory might not exist, which is fine
                    if (err.code !== 'ENOENT') {
                        throw err
                    }
                }
            }

            // Create destination directories
            mkdirSync(destDir, { recursive: true })
            mkdirSync(imagesDestDir, { recursive: true })

            // Copy files with corrected paths
            await copyFilesRecursive(sourceDir)

            // Copy images
            await copyImagesRecursive(imagesSourceDir)

            // Remove the temporary output directory
            await rm(sourceDir, { recursive: true, force: true })

            console.log('✓ Email templates moved to resources/views/mail')
            console.log('✓ Email images copied to public/images')
        } catch (error) {
            console.error('Error processing email templates:', error.message)
        }
    }
}
