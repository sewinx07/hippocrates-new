<?php
/**
 * app/Models/FoodCatalog.php
 * Aliments courants proposés à la saisie : [nom, type d'aliment, calories pour une portion moyenne].
 * Les valeurs sont des ordres de grandeur, que l'utilisateur peut corriger.
 */
final class FoodCatalog
{
    public const ITEMS = [
        ['Couscous au poisson', 'fish', 750], ['Couscous aux légumes', 'vegetables', 650], ['Lablabi', 'legumes', 600],
        ['Ojja aux merguez', 'eggs', 650], ['Chakchouka', 'eggs', 450], ['Brik à l\'œuf', 'eggs', 300],
        ['Salade mechouia', 'vegetables', 180], ['Salade tunisienne', 'vegetables', 220], ['Kafteji', 'vegetables', 500],
        ['Fricassé', 'cereals', 380], ['Bsissa au lait', 'cereals', 330], ['Chorba', 'cereals', 280],
        ['Poulet grillé et riz', 'meat', 650], ['Steak et légumes', 'meat', 520], ['Pâtes à la sauce tomate', 'cereals', 550],
        ['Pizza (une part)', 'fast_food', 300], ['Burger et frites', 'fast_food', 950], ['Chapati', 'fast_food', 700],
        ['Saumon et légumes', 'fish', 520], ['Thon et salade', 'fish', 350], ['Soupe de lentilles', 'legumes', 350],
        ['Omelette deux œufs', 'eggs', 220], ['Yaourt nature', 'dairy', 80], ['Fromage et pain complet', 'dairy', 320],
        ['Pomme', 'fruits', 80], ['Banane', 'fruits', 105], ['Orange', 'fruits', 70], ['Dattes (cinq)', 'fruits', 120],
        ['Amandes (30 g)', 'other', 175], ['Croissant', 'sweets', 270], ['Makroudh (une pièce)', 'sweets', 180],
        ['Thé à la menthe sucré', 'drinks', 60], ['Jus d\'orange', 'drinks', 110],
    ];
}
