/*
 * Blade-resolved assets
 *
 * These image files are referenced directly by Blade through Vite::asset().
 * Importing them from one explicit Vite entry guarantees that every path
 * exists in public/build/manifest.json without requiring each Blade view
 * to load a separate JavaScript bundle.
 */

import profile12 from '../images/profile-12.jpeg';
import moneyBag from '../images/money-bag.png';
import profile1 from '../images/profile-1.jpeg';
import productCamera from '../images/product-camera.jpg';
import corkLogo from '../images/cork-logo.png';
import logo from '../images/logo.svg';
import logo2 from '../images/logo2.svg';
import errorImage from '../images/error.svg';
import masonryBlogStyle3 from '../images/masonry-blog-style-3.jpeg';
import profile14 from '../images/profile-14.jpeg';
import gridBlogStyle2 from '../images/grid-blog-style-2.jpeg';
import profile21 from '../images/profile-21.jpeg';
import listBlogStyle3 from '../images/list-blog-style-3.jpeg';
import masonryBlogStyle4 from '../images/masonry-blog-style-4.jpeg';
import profile2 from '../images/profile-2.jpeg';
import profile13 from '../images/profile-13.jpeg';

export const adminBladeAssets = Object.freeze({
    profile12,
    moneyBag,
    profile1,
    productCamera,
    corkLogo,
    logo,
    logo2,
    errorImage,
    masonryBlogStyle3,
    profile14,
    gridBlogStyle2,
    profile21,
    listBlogStyle3,
    masonryBlogStyle4,
    profile2,
    profile13,
});
