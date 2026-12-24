<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.90 — which site a pizzeria belongs to.
 * peetripizza.ee and pappapizza.ee are two sites with their own pizzeria numbers (2 = Saaremaa on one, Nõmme on the other),
 * while private_data/ is kept by one number. So OUR id of a Pappa Pizza point = PP19900_PAPPA_BASE + its number on
 * pappapizza.ee; a Peetri id stays as it is. The brand the owner sets by hand (pp1848_brand) is only the look, never the site.
 */
const PP19900_PAPPA_BASE=900000;
function pp19900_our_id(string $brand,int $remote): int {return $brand==='pappa'?PP19900_PAPPA_BASE+$remote:$remote;}
/** 'pappa' | 'peetri': the site of our id */
function pp19900_site_brand(int $id): string {return $id>PP19900_PAPPA_BASE?'pappa':'peetri';}
/** Address without a slash at the end */
function pp19900_site_url(int $id): string {return pp19900_site_brand($id)==='pappa'?'https://pappapizza.ee':'https://peetripizza.ee';}
/** The number of our id on its own site */
function pp19900_site_id(int $id): int {return $id>PP19900_PAPPA_BASE?$id-PP19900_PAPPA_BASE:$id;}
