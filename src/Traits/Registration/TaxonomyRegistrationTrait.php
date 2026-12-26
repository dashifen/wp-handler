<?php

namespace Dashifen\WP\Framework\Traits\Registration;

trait TaxonomyRegistrationTrait
{
  /**
   * Returns an array of taxonomy labels.  Updated December 2026 to match the
   * list documented within the get_taxonomy_labels core function.
   *
   * @param string $singular
   * @param string $plural
   * @param string $textDomain
   *
   * @return array
   */
  protected function getTaxonomyLabels(string $singular, string $plural, string $textDomain = "default"): array
  {
    return [
      "name"                       => _x($plural, "$singular General Name", $textDomain),
      "singular_name"              => _x($singular, "$singular Singular Name", $textDomain),
      "menu_name"                  => __($plural, $textDomain),
      "name_admin_bar"             => __($singular, $textDomain),
      "popular_items"              => __("Popular $plural", $textDomain),
      "search_items"               => __("Search $plural", $textDomain),
      "all_items"                  => __("All $plural", $textDomain),
      "parent_item"                => __("Parent $singular", $textDomain),
      "parent_item_colon"          => __("Parent $singular:", $textDomain),
      "name_field_description"     => __("How a $singular should appear on your site.", $textDomain),
      "slug_field_description"     => __("The URL-friendly version of this $singular.", $textDomain),
      "parent_field_description"   => __("Assign a parent to create a hierarchy of $plural.", $textDomain),
      "desc_field_description"     => __("Describe your $singular (not all themes show this information).", $textDomain),
      "edit_item"                  => __("Edit $singular", $textDomain),
      "view_item"                  => __("View $singular", $textDomain),
      "update_item"                => __("Update $singular", $textDomain),
      "add_new_item"               => __("Add New $singular", $textDomain),
      "new_item_name"              => __("New $singular Name", $textDomain),
      "template_name"              => __("$singular Archives", $textDomain),
      "separate_items_with_commas" => __("Separate $plural with commas", $textDomain),
      "add_or_remove_items"        => __("Add or remove $plural", $textDomain),
      "choose_from_most_used"      => __("Choose from the most used $plural", $textDomain),
      "not_found"                  => __("Not Found", $textDomain),
      "no_terms"                   => __("No $plural", $textDomain),
      "filter_by_item"             => __("Filter by $singular", $textDomain),
      "items_list_navigation"      => __("$plural list navigation", $textDomain),
      "items_list"                 => __("$plural list", $textDomain),
      "most_used"                  => __("Most Used $plural", $textDomain),
      "back_to_items"              => __("Back to $plural", $textDomain),
      "item_link"                  => __("$singular Link", $textDomain),
      "item_link_description"      => __("A link to a $singular", $textDomain),
    ];
  }
}
