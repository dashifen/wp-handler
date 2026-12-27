<?php

namespace Dashifen\WP\Framework\Agents;

interface AgentInterface
{
  // implementing this interface is what identifies an object as an agent.
  // otherwise, because each agent extends the handler objects, there'd be no
  // single way to identify them.  but, because the two abstract agent classes
  // implement this, it becomes the one thing that all agents are guaranteed to
  // have in common, even though it doesn't really do anything.
}
